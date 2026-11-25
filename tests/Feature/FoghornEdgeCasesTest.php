<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\FoghornAction;
use App\Models\Meta;
use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\Foghorn\FoghornAudience;
use App\Services\Foghorn\FoghornSettings;
use App\Services\ImportLDAPRoomsService;
use App\Services\RoomComputersService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

/** The less common paths: Foghorn errors, missing data, and settings that went stale. */
class FoghornEdgeCasesTest extends TestCase
{
    private const URL = 'http://foghorn.test:8080';

    private Room $lab;

    protected function setUp(): void
    {
        parent::setUp();

        app(FoghornSettings::class)->save(self::URL, 'fh_test_token');
        $this->lab = Room::create(['room_name' => 'Lab 1', 'room_dn' => 'ou=lab1,ou=rooms,dc=test,dc=local', 'room_active' => true]);
    }

    /** @param  list<string>|null  $names  null when the directory cannot be read */
    private function fakeComputers(?array $names = ['LAB1-PC01', 'LAB1-PC02']): void
    {
        $this->mock(RoomComputersService::class, function (MockInterface $mock) use ($names): void {
            $mock->shouldReceive('computerNames')->andReturn($names === null ? null : collect($names));
            $mock->shouldReceive('computerCount')->andReturn($names === null ? null : count($names));
            $mock->shouldReceive('cacheKey')->andReturn('k');
        });
    }

    private function lecturer(): User
    {
        $user = User::factory()->create();
        $user->assignRole('lecturer');
        $user->managedRooms()->attach($this->lab, ['created_by' => $user->id]);

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function service(): FoghornAlertService
    {
        return app(FoghornAlertService::class);
    }

    /** @param  array<string, mixed>  $attributes */
    private function action(string $kind, User $by, array $attributes = []): FoghornAction
    {
        return FoghornAction::create($attributes + [
            'kind' => $kind, 'foghorn_id' => 'x1', 'user_id' => $by->id, 'title' => 'Home time',
            'target_type' => 'rooms', 'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id],
        ]);
    }

    private function assertFoghornError(callable $run, string $message): void
    {
        try {
            $run();
            $this->fail('Expected a Foghorn error.');
        } catch (ValidationException $e) {
            $this->assertSame($message, $e->errors()['foghorn'][0]);
        }
    }

    // ---- admin pages ---------------------------------------------------------------------------

    public function test_a_password_login_instead_of_an_api_token_is_not_saved(): void
    {
        Http::fake([self::URL.'/api/me' => Http::response(['user' => ['username' => 'admin'], 'via_token' => false, 'scopes' => []])]);

        $this->actingAs($this->admin())->patch(route('admin.foghorn.update'), ['foghorn_url' => self::URL, 'foghorn_token' => 'session-cookie'])
            ->assertSessionHasErrors('foghorn_token');
    }

    public function test_import_now_reports_an_import_that_throws(): void
    {
        $this->mock(ImportLDAPRoomsService::class, fn (MockInterface $m) => $m->shouldReceive('import')->andThrow(new RuntimeException('LDAP is down')));

        $this->actingAs($this->admin())->post(route('admin.rooms.import'))
            ->assertSessionHasErrors(['rooms' => 'The room import failed: LDAP is down']);
    }

    public function test_import_now_reports_an_import_that_fails(): void
    {
        $this->mock(ImportLDAPRoomsService::class, fn (MockInterface $m) => $m->shouldReceive('import')
            ->andReturn(['success' => false, 'message' => 'No domain controller configured.']));

        $this->actingAs($this->admin())->post(route('admin.rooms.import'))
            ->assertSessionHasErrors(['rooms' => 'No domain controller configured.']);
    }

    public function test_import_now_without_counts_shows_just_the_message(): void
    {
        $this->mock(ImportLDAPRoomsService::class, fn (MockInterface $m) => $m->shouldReceive('import')
            ->andReturn(['success' => true, 'message' => 'Nothing to do.']));

        $this->actingAs($this->admin())->post(route('admin.rooms.import'))->assertSessionHas('success', 'Nothing to do.');
    }

    // ---- alert history and locks -----------------------------------------------------------------

    public function test_an_alerts_page_still_loads_when_foghorn_cannot_say_how_it_went(): void
    {
        $lecturer = $this->lecturer();
        $alert = $this->action('alert', $lecturer);
        Http::fake([self::URL.'/api/alerts/x1' => Http::response(['error' => 'oops', 'message' => 'Database locked.'], 500)]);

        $this->actingAs($lecturer)->get(route('alerts.show', $alert))->assertOk()->assertSee('Database locked.');
    }

    public function test_unlocking_a_lock_that_has_run_out_sends_nothing(): void
    {
        $lecturer = $this->lecturer();
        $lock = $this->action('lock', $lecturer, ['ends_at' => now()->subMinute()]);
        Http::fake();
        $this->fakeComputers();

        $this->actingAs($lecturer)->post(route('locks.unlock', $lock))->assertSessionHas('success', 'The lock on Lab 1 had already ended.');
        Http::assertNothingSent();
    }

    // ---- schedules ------------------------------------------------------------------------------------

    public function test_the_schedules_page_shows_foghorns_view_of_each_schedule(): void
    {
        $lecturer = $this->lecturer();
        $this->action('schedule', $lecturer, ['foghorn_id' => 's1', 'title' => 'Home time']);
        $this->action('schedule', $lecturer, ['foghorn_id' => 's2', 'title' => 'Gone missing']);
        Http::fake([self::URL.'/api/schedules' => Http::response([
            ['id' => 's1', 'name' => 'Home time', 'enabled' => false, 'days' => [1, 5], 'time' => '15:50', 'once' => '',
                'next_run' => now()->addDay()->toIso8601String(), 'last_error' => 'No computers online'],
        ])]);
        $this->fakeComputers();

        $this->actingAs($lecturer)->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Home time')
            ->assertSee('Paused')
            ->assertSee('Mon, Fri at 15:50')
            ->assertSee('No computers online')
            ->assertSee('no longer in Foghorn');
    }

    public function test_the_schedules_page_still_loads_when_foghorn_is_down(): void
    {
        Http::fake([self::URL.'/api/schedules' => Http::response(['error' => 'oops', 'message' => 'Database locked.'], 500)]);
        $this->fakeComputers();

        $this->actingAs($this->lecturer())->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Foghorn could not list its schedules: Database locked.');
    }

    public function test_an_admin_schedules_a_one_off_alert_to_every_computer(): void
    {
        Http::fake([self::URL.'/api/schedules' => Http::response(['id' => 's3'], 201)]);
        $once = now()->addDay()->format('Y-m-d\TH:i');

        $this->actingAs($this->admin())->post(route('schedules.store'), [
            'audience' => 'everyone', 'when' => 'once', 'once' => $once,
            'title' => 'Server maintenance', 'level' => 'warning', 'display' => 'center',
        ])->assertSessionHas('success', 'Scheduled "Server maintenance" for every computer.');

        Http::assertSent(fn (Request $r): bool => $r['once'] === $once && $r['spec']['target'] === ['all' => true] && ! isset($r['days']));
    }

    public function test_a_lecturer_cannot_schedule_for_a_room_that_does_not_exist(): void
    {
        Http::fake();

        $this->actingAs($this->lecturer())->post(route('schedules.store'), [
            'audience' => 'rooms', 'rooms' => [999], 'when' => 'weekly', 'days' => [1], 'time' => '09:00',
            'title' => 'Hi', 'level' => 'info', 'display' => 'corner',
        ])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_a_paused_schedule_is_resumed(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['foghorn_id' => 's1']);
        Http::fake([
            self::URL.'/api/schedules/s1' => Http::response(['ok' => true]),
            self::URL.'/api/schedules' => Http::response([['id' => 's1', 'name' => 'Home time', 'enabled' => false,
                'once' => '2030-01-01T09:00:00Z', 'spec' => ['title' => 'Hi']]]),
        ]);

        $this->actingAs($lecturer)->post(route('schedules.toggle', $action))->assertSessionHas('success', '"Home time" resumed.');
        Http::assertSent(fn (Request $r): bool => $r->method() === 'PUT' && $r['enabled'] === true && $r['once'] === '2030-01-01T09:00:00Z');
    }

    public function test_pausing_a_schedule_foghorn_no_longer_has_clears_it(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['foghorn_id' => 's1']);
        Http::fake([self::URL.'/api/schedules' => Http::response([])]);

        $this->actingAs($lecturer)->post(route('schedules.toggle', $action))
            ->assertSessionHasErrors(['foghorn' => 'That schedule no longer exists in Foghorn.']);
        $this->assertNotNull($action->fresh()->finished_at);
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_schedule_toggle_fail']);
    }

    public function test_pausing_a_schedule_reports_foghorns_error(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['foghorn_id' => 's1']);
        Http::fake([self::URL.'/api/schedules' => Http::response(['error' => 'oops', 'message' => 'Database locked.'], 500)]);

        $this->actingAs($lecturer)->post(route('schedules.toggle', $action))
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not change the schedule: Database locked.']);
        $this->assertNull($action->fresh()->finished_at);
    }

    public function test_sending_a_schedule_now_reports_foghorns_error(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['foghorn_id' => 's1']);
        Http::fake([self::URL.'/api/schedules/s1/run' => Http::response(['error' => 'oops', 'message' => 'Paused.'], 409)]);

        $this->actingAs($lecturer)->post(route('schedules.run', $action))
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not send it: Paused.']);
        $this->assertDatabaseMissing('foghorn_actions', ['kind' => 'alert']);
    }

    public function test_deleting_a_schedule_reports_foghorns_error(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['foghorn_id' => 's1']);
        Http::fake([self::URL.'/api/schedules/s1' => Http::response(['error' => 'oops', 'message' => 'Database locked.'], 500)]);

        $this->actingAs($lecturer)->delete(route('schedules.destroy', $action))
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not delete the schedule: Database locked.']);
        $this->assertNull($action->fresh()->finished_at);
    }

    public function test_deleting_a_schedule_foghorn_no_longer_has_clears_it(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['foghorn_id' => 's1']);
        Http::fake([self::URL.'/api/schedules/s1' => Http::response(['error' => 'not_found', 'message' => 'No such schedule.'], 404)]);

        $this->actingAs($lecturer)->delete(route('schedules.destroy', $action))->assertSessionHas('success');
        $this->assertNotNull($action->fresh()->finished_at);
    }

    public function test_a_finished_schedule_cannot_be_changed(): void
    {
        $lecturer = $this->lecturer();
        $action = $this->action('schedule', $lecturer, ['finished_at' => now()]);

        $this->actingAs($lecturer)->post(route('schedules.run', $action))->assertNotFound();
    }

    // ---- the alert service ------------------------------------------------------------------------

    public function test_people_without_alert_permission_have_no_rooms_to_alert(): void
    {
        $this->assertTrue($this->service()->roomsFor(User::factory()->create())->isEmpty());
    }

    public function test_nothing_is_sent_when_a_rooms_computers_cannot_be_read(): void
    {
        $this->fakeComputers(null);

        $this->assertFoghornError(fn () => $this->service()->roomsTarget(collect([$this->lab])),
            'The computers in Lab 1 could not be read from the directory, so nothing was sent.');
    }

    public function test_an_empty_set_of_rooms_says_those_rooms(): void
    {
        $this->fakeComputers([]);
        $other = Room::create(['room_name' => 'Lab 2', 'room_dn' => 'ou=lab2,ou=rooms,dc=test,dc=local', 'room_active' => true]);

        $this->assertFoghornError(fn () => $this->service()->roomsTarget(collect([$this->lab, $other])),
            'There are no computers in those rooms to send to.');
    }

    public function test_alert_timings_are_passed_on_when_set(): void
    {
        $spec = $this->service()->alertSpec(['title' => 'Hi', 'level' => 'info', 'display' => 'corner',
            'display_seconds' => '30', 'expires_minutes' => '0']);

        $this->assertSame(30, $spec['display_seconds']);
        $this->assertArrayNotHasKey('expires_minutes', $spec);
    }

    public function test_recalling_an_alert_foghorn_already_forgot_still_finishes_it(): void
    {
        $lecturer = $this->lecturer();
        $alert = $this->action('alert', $lecturer);
        Http::fake([self::URL.'/api/alerts/x1/recall' => Http::response(['error' => 'not_found', 'message' => 'No such alert.'], 404)]);

        $this->service()->recall($lecturer, $alert);

        $this->assertNotNull($alert->fresh()->finished_at);
    }

    public function test_active_locks_include_every_computer_locks_and_match_one_computer(): void
    {
        $admin = $this->admin();
        $everyone = $this->action('lock', $admin, ['target_type' => 'everyone', 'room_ids' => [], 'ends_at' => now()->addHour()]);
        $pc1 = $this->action('lock', $admin, ['target_type' => 'computer', 'computer' => 'LAB1-PC01', 'ends_at' => now()->addHour()]);
        $room = $this->action('lock', $admin, ['ends_at' => now()->addHour()]);
        $this->action('lock', $admin, ['target_type' => 'computer', 'computer' => 'LAB1-PC02', 'ends_at' => now()->addHour()]);

        $ids = $this->service()->activeLocksFor([$this->lab->id], 'lab1-pc01')->pluck('id')->sort()->values()->all();

        $this->assertSame([$everyone->id, $pc1->id, $room->id], $ids);
    }

    public function test_look_ups_return_nothing_when_foghorn_is_not_set_up(): void
    {
        app(FoghornSettings::class)->forget();

        $this->assertNull($this->service()->computerStatuses());
        $this->assertSame(['templates' => [], 'sounds' => [], 'icons' => []], $this->service()->formOptions());
    }

    public function test_form_options_come_from_foghorn(): void
    {
        Http::fake([
            self::URL.'/api/templates' => Http::response([['id' => 't1', 'name' => 'Fire drill', 'spec' => []]]),
            self::URL.'/api/sounds' => Http::response([['id' => 'snd1', 'name' => 'Bell']]),
            self::URL.'/api/meta' => Http::response(['icons' => ['alarm' => '⏰', 'bell' => '🔔']]),
        ]);

        $options = $this->service()->formOptions();

        $this->assertSame('Fire drill', $options['templates'][0]['name']);
        $this->assertSame('Bell', $options['sounds'][0]['name']);
        $this->assertSame(['alarm', 'bell'], $options['icons']);
    }

    // ---- audiences, settings and computers ---------------------------------------------------------

    public function test_an_audience_is_rebuilt_from_what_was_recorded(): void
    {
        $admin = $this->admin();

        $everyone = FoghornAudience::fromAction($this->action('alert', $admin, ['target_type' => 'everyone', 'room_ids' => []]));
        $computer = FoghornAudience::fromAction($this->action('alert', $admin, ['target_type' => 'computer', 'computer' => 'LAB1-PC01']));

        $this->assertTrue($everyone->isEveryone());
        $this->assertSame('LAB1-PC01', $computer->computer);
        $this->assertSame([$this->lab->id], $computer->roomIds());
    }

    public function test_a_token_saved_under_an_old_app_key_counts_as_missing(): void
    {
        Meta::set(FoghornSettings::TOKEN_KEY, 'not-encrypted-with-this-key');

        $this->assertNull(app(FoghornSettings::class)->token());
        $this->assertFalse(app(FoghornSettings::class)->isConfigured());
    }

    public function test_computers_cannot_be_read_without_a_domain_controller(): void
    {
        DomainController::query()->delete();

        $this->assertNull(app(RoomComputersService::class)->computerNames($this->lab));
    }

    public function test_a_directory_error_is_logged_and_reads_as_unknown(): void
    {
        $dc = $this->mock(DomainController::class, fn (MockInterface $m) => $m->shouldReceive('getComputerNamesInOU')->andThrow(new RuntimeException('Timed out')));
        $service = new class($dc) extends RoomComputersService
        {
            public function __construct(private readonly DomainController $dc) {}

            protected function getDomainController(): DomainController
            {
                return $this->dc;
            }
        };
        $log = Log::spy();

        $this->assertNull($service->computerNames($this->lab));
        $log->shouldHaveReceived('warning')->with('Could not read the computers in room Lab 1: Timed out');
    }
}
