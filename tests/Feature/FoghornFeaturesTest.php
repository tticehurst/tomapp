<?php

namespace Tests\Feature;

use App\Models\FoghornAction;
use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornSettings;
use App\Services\RoomComputersService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

/** Single computers, full alert options, history and recall, Send-page locks, and schedules. */
class FoghornFeaturesTest extends TestCase
{
    private const URL = 'http://foghorn.test:8080';

    private Room $lab;

    private Room $library;

    protected function setUp(): void
    {
        parent::setUp();

        app(FoghornSettings::class)->save(self::URL, 'fh_test_token');
        $this->lab = Room::create(['room_name' => 'Lab 1', 'room_dn' => 'ou=lab1,ou=rooms,dc=test,dc=local', 'room_active' => true]);
        $this->library = Room::create(['room_name' => 'Library', 'room_dn' => 'ou=library,ou=rooms,dc=test,dc=local', 'room_active' => true]);

        $computers = ['Lab 1' => ['LAB1-PC01', 'LAB1-PC02'], 'Library' => ['LIB-PC01']];
        $this->mock(RoomComputersService::class, function (MockInterface $mock) use ($computers): void {
            $mock->shouldReceive('computerNames')->andReturnUsing(fn (Room $r) => collect($computers[$r->room_name] ?? []));
            $mock->shouldReceive('computerCount')->andReturnUsing(fn (Room $r) => count($computers[$r->room_name] ?? []));
        });
    }

    private function lecturer(Room ...$rooms): User
    {
        $user = User::factory()->create();
        $user->assignRole('lecturer');
        foreach ($rooms as $room) {
            $user->managedRooms()->attach($room, ['created_by' => $user->id]);
        }

        return $user;
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    // ---- one computer ------------------------------------------------------------------

    public function test_a_computer_page_shows_what_foghorn_knows(): void
    {
        Http::fake([self::URL.'/api/clients' => Http::response([
            ['hostname' => 'lab1-pc01', 'user' => 'EXAMPLE\\jsmith', 'online' => true, 'ip' => '10.20.30.41',
                'os' => 'Windows 11 Pro', 'version' => '1.3.0', 'last_seen' => now()->toIso8601String()],
        ])]);

        $this->actingAs($this->lecturer($this->lab))->get(route('rooms.computer', [$this->lab, 'LAB1-PC01']))
            ->assertOk()
            ->assertSee('EXAMPLE\\jsmith')
            ->assertSee('10.20.30.41')
            ->assertSee('Windows 11 Pro')
            ->assertSee('data-pest="computer-alert-form"', false)
            ->assertSee('data-pest="computer-lock-form"', false);
    }

    public function test_a_computer_without_a_foghorn_client_says_so(): void
    {
        Http::fake([self::URL.'/api/clients' => Http::response([])]);

        $this->actingAs($this->lecturer($this->lab))->get(route('rooms.computer', [$this->lab, 'LAB1-PC02']))
            ->assertOk()
            ->assertSee('data-pest="no-client"', false);
    }

    public function test_a_computer_that_is_not_in_the_room_is_not_found(): void
    {
        $this->actingAs($this->lecturer($this->lab))->get(route('rooms.computer', [$this->lab, 'LIB-PC01']))->assertNotFound();
    }

    public function test_an_alert_and_a_lock_reach_only_the_one_computer(): void
    {
        Http::fake([
            self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a9'], 'online_reach' => 1], 201),
            self::URL.'/api/locks' => Http::response(['lock' => ['id' => 'l9'], 'online_reach' => 1], 201),
        ]);
        $lecturer = $this->lecturer($this->lab);

        $this->actingAs($lecturer)->post(route('rooms.computer.alert', [$this->lab, 'lab1-pc02']),
            ['title' => 'Please log off', 'level' => 'info', 'display' => 'corner'])
            ->assertSessionHas('success', 'Alert sent to LAB1-PC02 in Lab 1: on 1 computer now.');
        $this->actingAs($lecturer)->post(route('rooms.computer.lock', [$this->lab, 'LAB1-PC02']),
            ['duration_minutes' => 5, 'mode' => 'blank'])
            ->assertSessionHas('success');

        $only = ['rules' => [['field' => 'hostname', 'pattern' => 'LAB1-PC02']]];
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/api/alerts') && $r['target'] === $only);
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/api/locks') && $r['target'] === $only);
        $this->assertDatabaseHas('foghorn_actions', ['kind' => 'lock', 'target_type' => 'computer', 'computer' => 'LAB1-PC02', 'foghorn_id' => 'l9']);
    }

    public function test_a_lecturer_cannot_alert_a_computer_in_someone_elses_room(): void
    {
        Http::fake();

        $this->actingAs($this->lecturer($this->lab))->post(route('rooms.computer.alert', [$this->library, 'LIB-PC01']),
            ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertForbidden();
        Http::assertNothingSent();
    }

    // ---- full alert options ----------------------------------------------------------------

    public function test_more_options_are_passed_to_foghorn(): void
    {
        Http::fake([self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a1'], 'online_reach' => 2], 201)]);

        $this->actingAs($this->lecturer($this->lab))->post(route('rooms.foghorn.alert', $this->lab), [
            'title' => 'Fire drill: are you out?', 'level' => 'critical', 'display' => 'fullscreen',
            'icon' => 'alarm', 'link' => 'https://example.org/drill', 'display_seconds' => '', 'accent' => '#c3301c',
            'dismiss_label' => 'Got it', 'sound_id' => 'snd1', 'sound_loop' => '1',
            'responses' => ["I'm out safely", 'I need help', '', ''],
        ])->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $r): bool => $r['icon'] === 'alarm'
            && $r['link'] === 'https://example.org/drill'
            && $r['accent'] === '#c3301c'
            && $r['dismiss_label'] === 'Got it'
            && $r['sound_id'] === 'snd1' && $r['sound'] === true && $r['sound_loop'] === true
            && $r['responses'] === ["I'm out safely", 'I need help']
            && $r['require_ack'] === true           // reply buttons need an answer
            && $r['label'] === 'Lab 1'              // the room's name in the band
            && ! isset($r['display_seconds']));     // left to Foghorn's default
    }

    // ---- the Send page: locks ----------------------------------------------------------------

    public function test_a_lecturer_locks_several_rooms_from_the_send_page(): void
    {
        Http::fake([self::URL.'/api/locks' => Http::response(['lock' => ['id' => 'l1'], 'online_reach' => 3], 201)]);
        $lecturer = $this->lecturer($this->lab, $this->library);

        $this->actingAs($lecturer)->post(route('alerts.lock'), [
            'audience' => 'rooms', 'rooms' => [$this->lab->id, $this->library->id],
            'lock_message' => 'Exam starting', 'duration_minutes' => 30, 'mode' => 'freeze',
        ])->assertRedirect(route('locks.index'))
            ->assertSessionHas('success', 'Screens of Lab 1 and Library locked for 30 minutes: 3 computers on now.');

        Http::assertSent(fn (Request $r): bool => array_column($r['target']['rules'], 'pattern') === ['LAB1-PC01', 'LAB1-PC02', 'LIB-PC01']);
        $this->actingAs($lecturer)->get(route('locks.index'))->assertOk()->assertSee('Lab 1 and Library')->assertSee('Exam starting');
    }

    public function test_only_people_with_everyone_can_lock_every_computer(): void
    {
        Http::fake([self::URL.'/api/locks' => Http::response(['lock' => ['id' => 'l2'], 'online_reach' => 40], 201)]);
        $form = ['audience' => 'everyone', 'duration_minutes' => 5, 'mode' => 'blank'];

        $this->actingAs($this->lecturer($this->lab))->post(route('alerts.lock'), $form)->assertForbidden();
        $this->actingAs($this->admin())->post(route('alerts.lock'), $form)->assertRedirect(route('locks.index'));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => $r['target'] === ['all' => true]);
    }

    // ---- history and recall --------------------------------------------------------------------

    public function test_the_history_shows_how_an_alert_landed_and_it_can_be_recalled(): void
    {
        Http::fake([
            self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a7'], 'online_reach' => 2], 201),
            self::URL.'/api/alerts/a7' => Http::response([
                'id' => 'a7', 'status' => 'active',
                'spec' => ['title' => 'Are you out?', 'level' => 'critical', 'display' => 'fullscreen', 'require_ack' => true],
                'totals' => ['sent' => 2, 'displayed' => 2, 'acked' => 1, 'responses' => ["I'm out" => 1]],
                'deliveries' => [['hostname' => 'LAB1-PC01', 'user' => 'jsmith', 'displayed_at' => now()->toIso8601String(), 'response' => "I'm out"]],
            ]),
            self::URL.'/api/alerts/a7/recall' => Http::response(['id' => 'a7', 'status' => 'recalled']),
        ]);
        $lecturer = $this->lecturer($this->lab);

        $this->actingAs($lecturer)->post(route('alerts.store'), [
            'audience' => 'rooms', 'rooms' => [$this->lab->id], 'title' => 'Are you out?', 'level' => 'critical', 'display' => 'fullscreen',
        ]);
        $alert = FoghornAction::where('kind', 'alert')->sole();

        $this->actingAs($lecturer)->get(route('alerts.index'))->assertOk()->assertSee('Are you out?')->assertSee(route('alerts.show', $alert));
        $this->actingAs($lecturer)->get(route('alerts.show', $alert))
            ->assertOk()
            ->assertSee('data-pest="alert-totals"', false)
            ->assertSee('jsmith')
            ->assertSee("I'm out")
            ->assertSee('Recall');

        $this->actingAs($lecturer)->post(route('alerts.recall', $alert))->assertSessionHas('success');
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/api/alerts/a7/recall'));
        $this->assertNotNull($alert->fresh()->finished_at);
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_recall', 'target_room_id' => $this->lab->id]);
    }

    public function test_lecturers_see_only_their_own_alerts_and_admins_see_all(): void
    {
        $mine = $this->lecturer($this->lab);
        $theirs = $this->lecturer($this->library);
        $theirAlert = FoghornAction::create(['kind' => 'alert', 'foghorn_id' => 'x', 'user_id' => $theirs->id, 'title' => 'Library closing',
            'target_type' => 'rooms', 'target_label' => 'Library', 'room_ids' => [$this->library->id]]);

        $this->actingAs($mine)->get(route('alerts.index'))->assertDontSee('Library closing');
        $this->actingAs($mine)->get(route('alerts.show', $theirAlert))->assertForbidden();
        $this->actingAs($mine)->post(route('alerts.recall', $theirAlert))->assertForbidden();
        $this->actingAs($this->admin())->get(route('alerts.index'))->assertSee('Library closing');
    }

    // ---- schedules -------------------------------------------------------------------------------

    public function test_a_weekly_schedule_is_created_paused_run_and_deleted(): void
    {
        $schedule = ['id' => 's1', 'name' => 'Home time', 'enabled' => true, 'days' => [1, 2, 3, 4, 5], 'time' => '15:50', 'once' => '',
            'spec' => ['title' => 'Save your work', 'target' => ['rules' => []]], 'next_run' => now()->addDay()->toIso8601String()];
        Http::fake([
            self::URL.'/api/schedules/s1/run' => Http::response(['alert' => ['id' => 'a5', 'spec' => ['title' => 'Save your work']]], 201),
            self::URL.'/api/schedules/s1' => Http::response(['ok' => true]),
            self::URL.'/api/schedules' => Http::sequence()
                ->push($schedule)            // POST: created
                ->push([$schedule])          // GET for the toggle
                ->push([$schedule]),         // GET for the index page
        ]);
        $lecturer = $this->lecturer($this->lab);

        $this->actingAs($lecturer)->post(route('schedules.store'), [
            'name' => 'Home time', 'audience' => 'rooms', 'rooms' => [$this->lab->id], 'when' => 'weekly',
            'days' => [1, 2, 3, 4, 5], 'time' => '15:50', 'title' => 'Save your work', 'level' => 'info', 'display' => 'corner',
        ])->assertSessionHas('success', 'Scheduled "Home time" for Lab 1.');

        Http::assertSent(fn (Request $r): bool => $r->method() === 'POST' && str_ends_with($r->url(), '/api/schedules')
            && $r['days'] === [1, 2, 3, 4, 5] && $r['time'] === '15:50' && $r['spec']['title'] === 'Save your work'
            && array_column($r['spec']['target']['rules'], 'pattern') === ['LAB1-PC01', 'LAB1-PC02']);
        $action = FoghornAction::where('kind', 'schedule')->sole();

        $this->actingAs($lecturer)->post(route('schedules.toggle', $action))->assertSessionHas('success', '"Home time" paused.');
        Http::assertSent(fn (Request $r): bool => $r->method() === 'PUT' && $r['enabled'] === false && $r['time'] === '15:50');

        $this->actingAs($lecturer)->post(route('schedules.run', $action))->assertSessionHas('success');
        $this->assertDatabaseHas('foghorn_actions', ['kind' => 'alert', 'foghorn_id' => 'a5', 'user_id' => $lecturer->id]);

        $this->actingAs($lecturer)->delete(route('schedules.destroy', $action))->assertSessionHas('success');
        Http::assertSent(fn (Request $r): bool => $r->method() === 'DELETE' && str_ends_with($r->url(), '/api/schedules/s1'));
        $this->assertNotNull($action->fresh()->finished_at);
    }

    public function test_a_one_off_schedule_must_be_in_the_future(): void
    {
        Http::fake();

        $this->actingAs($this->lecturer($this->lab))->post(route('schedules.store'), [
            'audience' => 'rooms', 'rooms' => [$this->lab->id], 'when' => 'once', 'once' => now()->subHour()->format('Y-m-d\TH:i'),
            'title' => 'Too late', 'level' => 'info', 'display' => 'corner',
        ])->assertSessionHasErrors('once');
        Http::assertNothingSent();
    }

    public function test_people_without_the_schedule_permission_cannot_schedule(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('access alerts');

        $this->actingAs($user)->get(route('schedules.index'))->assertForbidden();
    }
}
