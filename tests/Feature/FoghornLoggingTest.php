<?php

namespace Tests\Feature;

use App\Models\FoghornAction;
use App\Models\Log;
use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornAlertService;
use App\Services\Foghorn\FoghornAudience;
use App\Services\Foghorn\FoghornSettings;
use App\Services\RoomComputersService;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

/**
 * Every time tomapp asks Foghorn to do something, the audit log gets an
 * "{action}_attempt" entry first, then "{action}" when it worked or
 * "{action}_fail" (with the reason) when it did not.
 */
class FoghornLoggingTest extends TestCase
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

        $computers = ['Lab 1' => ['LAB1-PC01', 'LAB1-PC02'], 'Library' => []];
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

    /** @return list<string> the Foghorn log actions, oldest first */
    private function loggedActions(): array
    {
        return Log::where('action', 'like', 'foghorn_%')->orderBy('id')->pluck('action')->all();
    }

    /** @return array<string, string> */
    private function alertForm(): array
    {
        return ['title' => 'Fire drill', 'level' => 'critical', 'display' => 'fullscreen'];
    }

    // ---- alerts --------------------------------------------------------------------------

    public function test_a_sent_alert_logs_the_attempt_and_the_success(): void
    {
        Http::fake([self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a1'], 'online_reach' => 2], 201)]);
        $lecturer = $this->lecturer($this->lab);

        $this->actingAs($lecturer)->post(route('rooms.foghorn.alert', $this->lab), $this->alertForm())->assertSessionHasNoErrors();

        $this->assertSame(['foghorn_alert_attempt', 'foghorn_alert'], $this->loggedActions());
        $this->assertDatabaseHas('logs', [
            'action' => 'foghorn_alert_attempt', 'actor_id' => $lecturer->id, 'target_room_id' => $this->lab->id,
            'log_content' => 'Trying to send Foghorn alert "Fire drill" to Lab 1',
        ]);
    }

    public function test_an_alert_foghorn_refuses_logs_the_failure_and_why(): void
    {
        Http::fake([self::URL.'/api/alerts' => Http::response(['error' => 'bad_request', 'message' => 'That icon does not exist.'], 422)]);
        $lecturer = $this->lecturer($this->lab);

        $this->actingAs($lecturer)->post(route('rooms.foghorn.alert', $this->lab), $this->alertForm())->assertSessionHasErrors('foghorn');

        $this->assertSame(['foghorn_alert_attempt', 'foghorn_alert_fail'], $this->loggedActions());
        $this->assertDatabaseHas('logs', [
            'action' => 'foghorn_alert_fail', 'actor_id' => $lecturer->id, 'target_room_id' => $this->lab->id,
            'log_content' => 'Failed to send Foghorn alert "Fire drill" to Lab 1: Foghorn did not send the alert: That icon does not exist.',
        ]);
        $this->assertDatabaseMissing('foghorn_actions', ['kind' => 'alert']);
    }

    public function test_an_alert_to_a_room_with_no_computers_logs_the_failure(): void
    {
        Http::fake();

        $this->actingAs($this->lecturer($this->library))->post(route('rooms.foghorn.alert', $this->library), $this->alertForm())
            ->assertSessionHasErrors(['foghorn' => 'There are no computers in this room to send to.']);

        Http::assertNothingSent();
        $this->assertSame(['foghorn_alert_attempt', 'foghorn_alert_fail'], $this->loggedActions());
    }

    public function test_an_alert_when_foghorn_is_not_set_up_logs_the_failure(): void
    {
        app(FoghornSettings::class)->forget();
        Http::fake();

        $this->actingAs($this->lecturer($this->lab))->post(route('rooms.foghorn.alert', $this->lab), $this->alertForm())
            ->assertSessionHasErrors('foghorn');

        $this->assertSame(['foghorn_alert_attempt', 'foghorn_alert_fail'], $this->loggedActions());
        $this->assertStringContainsString('Foghorn is not set up', (string) Log::where('action', 'foghorn_alert_fail')->value('log_content'));
    }

    public function test_an_alert_to_several_rooms_logs_once_per_room(): void
    {
        Http::fake([self::URL.'/api/alerts' => Http::response(['error' => 'unavailable', 'message' => 'Down for maintenance.'], 503)]);
        $this->mock(RoomComputersService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('computerNames')->andReturn(collect(['PC-01']));
            $mock->shouldReceive('computerCount')->andReturn(1);
        });

        $this->actingAs($this->lecturer($this->lab, $this->library))->post(route('alerts.store'),
            ['audience' => 'rooms', 'rooms' => [$this->lab->id, $this->library->id]] + $this->alertForm());

        foreach ([$this->lab, $this->library] as $room) {
            $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert_attempt', 'target_room_id' => $room->id]);
            $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert_fail', 'target_room_id' => $room->id]);
        }
    }

    public function test_an_alert_to_every_computer_logs_without_a_room(): void
    {
        Http::fake([self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a2'], 'online_reach' => 40], 201)]);

        $this->actingAs($this->admin())->post(route('alerts.store'), ['audience' => 'everyone'] + $this->alertForm())
            ->assertSessionHasNoErrors();

        $this->assertSame(['foghorn_alert_attempt', 'foghorn_alert'], $this->loggedActions());
        $this->assertSame(0, Log::where('action', 'like', 'foghorn_%')->whereNotNull('target_room_id')->count());
    }

    // ---- recall, lock and unlock ---------------------------------------------------------------

    public function test_a_failed_recall_is_logged_and_the_alert_stays_live(): void
    {
        $lecturer = $this->lecturer($this->lab);
        $alert = FoghornAction::create(['kind' => 'alert', 'foghorn_id' => 'a3', 'user_id' => $lecturer->id, 'title' => 'Hello',
            'target_type' => 'rooms', 'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id]]);
        Http::fake([self::URL.'/api/alerts/a3/recall' => Http::response(['error' => 'oops', 'message' => 'Database locked.'], 500)]);

        $this->actingAs($lecturer)->post(route('alerts.recall', $alert))
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not recall the alert: Database locked.']);

        $this->assertNull($alert->fresh()->finished_at);
        $this->assertSame(['foghorn_recall_attempt', 'foghorn_recall_fail'], $this->loggedActions());
    }

    public function test_a_lock_logs_the_attempt_and_the_success(): void
    {
        Http::fake([self::URL.'/api/locks' => Http::response(['lock' => ['id' => 'l1'], 'online_reach' => 2], 201)]);

        $this->actingAs($this->lecturer($this->lab))->post(route('rooms.foghorn.lock', $this->lab), ['duration_minutes' => 10, 'mode' => 'blank'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['foghorn_lock_attempt', 'foghorn_lock'], $this->loggedActions());
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_lock_attempt', 'log_content' => 'Trying to lock the screens of Lab 1 for 10 minutes']);
    }

    public function test_a_lock_foghorn_refuses_logs_the_failure(): void
    {
        Http::fake([self::URL.'/api/locks' => Http::response(['error' => 'forbidden', 'message' => 'This token cannot lock screens.'], 403)]);

        $this->actingAs($this->lecturer($this->lab))->post(route('rooms.foghorn.lock', $this->lab), ['duration_minutes' => 10, 'mode' => 'blank'])
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not lock the screens: This token cannot lock screens.']);

        $this->assertSame(['foghorn_lock_attempt', 'foghorn_lock_fail'], $this->loggedActions());
        $this->assertDatabaseMissing('foghorn_actions', ['kind' => 'lock']);
    }

    public function test_a_failed_unlock_is_logged_and_the_lock_stays(): void
    {
        $lecturer = $this->lecturer($this->lab);
        $lock = FoghornAction::create(['kind' => 'lock', 'foghorn_id' => 'l2', 'user_id' => $lecturer->id, 'target_type' => 'rooms',
            'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id], 'ends_at' => now()->addMinutes(5)]);
        Http::fake([self::URL.'/api/locks/l2/unlock' => Http::response(['error' => 'oops', 'message' => 'Try again.'], 500)]);

        $this->actingAs($lecturer)->post(route('locks.unlock', $lock))
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not unlock the screens: Try again.']);

        $this->assertTrue($lock->fresh()->isActiveLock());
        $this->assertSame(['foghorn_unlock_attempt', 'foghorn_unlock_fail'], $this->loggedActions());
    }

    // ---- schedules ---------------------------------------------------------------------------------

    public function test_schedule_actions_log_their_attempts_and_successes(): void
    {
        $schedule = ['id' => 's1', 'name' => 'Home time', 'enabled' => true, 'days' => [1], 'time' => '15:50', 'once' => '',
            'spec' => ['title' => 'Save your work', 'target' => ['rules' => []]]];
        Http::fake([
            self::URL.'/api/schedules/s1/run' => Http::response(['alert' => ['id' => 'a5']], 201),
            self::URL.'/api/schedules/s1' => Http::response(['ok' => true]),
            self::URL.'/api/schedules' => Http::sequence()->push($schedule)->push([$schedule]),
        ]);
        $lecturer = $this->lecturer($this->lab);

        $this->actingAs($lecturer)->post(route('schedules.store'), [
            'name' => 'Home time', 'audience' => 'rooms', 'rooms' => [$this->lab->id], 'when' => 'weekly',
            'days' => [1], 'time' => '15:50', 'title' => 'Save your work', 'level' => 'info', 'display' => 'corner',
        ])->assertSessionHasNoErrors();
        $action = FoghornAction::where('kind', 'schedule')->sole();
        $this->actingAs($lecturer)->post(route('schedules.toggle', $action))->assertSessionHasNoErrors();
        $this->actingAs($lecturer)->post(route('schedules.run', $action))->assertSessionHasNoErrors();
        $this->actingAs($lecturer)->delete(route('schedules.destroy', $action))->assertSessionHasNoErrors();

        $this->assertSame([
            'foghorn_schedule_attempt', 'foghorn_schedule',
            'foghorn_schedule_toggle_attempt', 'foghorn_schedule_toggle',
            'foghorn_schedule_run_attempt', 'foghorn_schedule_run',
            'foghorn_schedule_delete_attempt', 'foghorn_schedule_delete',
        ], $this->loggedActions());
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_schedule_toggle', 'log_content' => 'Paused the schedule "Home time"']);
        $this->assertSame(8, Log::where('action', 'like', 'foghorn_%')->where('target_room_id', $this->lab->id)->count());
    }

    public function test_a_schedule_foghorn_refuses_logs_the_failure(): void
    {
        Http::fake([self::URL.'/api/schedules' => Http::response(['error' => 'bad_request', 'message' => 'Invalid time.'], 422)]);

        $this->actingAs($this->lecturer($this->lab))->post(route('schedules.store'), [
            'audience' => 'rooms', 'rooms' => [$this->lab->id], 'when' => 'weekly',
            'days' => [1], 'time' => '15:50', 'title' => 'Save your work', 'level' => 'info', 'display' => 'corner',
        ])->assertSessionHasErrors(['foghorn' => 'Foghorn did not save the schedule: Invalid time.']);

        $this->assertSame(['foghorn_schedule_attempt', 'foghorn_schedule_fail'], $this->loggedActions());
        $this->assertDatabaseMissing('foghorn_actions', ['kind' => 'schedule']);
    }

    // ---- the service itself ---------------------------------------------------------------------------

    public function test_an_unexpected_error_is_logged_and_passed_on(): void
    {
        $user = $this->lecturer($this->lab);

        $caught = null;
        try {
            app(FoghornAlertService::class)->attempt($user, FoghornAudience::room($this->lab), 'foghorn_alert', 'send a test',
                fn () => throw new RuntimeException('Disk full'));
        } catch (RuntimeException $e) {
            $caught = $e;
        }

        $this->assertSame('Disk full', $caught->getMessage(), 'The error should have been passed on.');

        $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert_fail', 'log_content' => 'Failed to send a test: Disk full', 'target_room_id' => $this->lab->id]);
    }
}
