<?php

use App\Models\FoghornAction;
use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornSettings;
use App\Services\RoomComputersService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;

const FOGHORN_BROWSER_URL = 'http://foghorn.test:8080';

describe('foghorn functionality', function () {
    beforeEach(function () {
        app(FoghornSettings::class)->save(FOGHORN_BROWSER_URL, 'fh_test_token');

        $this->lab = Room::create(['room_name' => 'Lab 1', 'room_dn' => 'ou=lab1,ou=rooms,dc=test,dc=local', 'room_active' => true]);
        $this->library = Room::create(['room_name' => 'Library', 'room_dn' => 'ou=library,ou=rooms,dc=test,dc=local', 'room_active' => true]);

        $computers = ['Lab 1' => ['LAB1-PC01', 'LAB1-PC02'], 'Library' => ['LIB-PC01']];
        $this->mock(RoomComputersService::class, function (MockInterface $mock) use ($computers): void {
            $mock->shouldReceive('computerNames')->andReturnUsing(fn (Room $r) => collect($computers[$r->room_name] ?? []));
            $mock->shouldReceive('computerCount')->andReturnUsing(fn (Room $r) => count($computers[$r->room_name] ?? []));
        });

        $this->lecturer = User::factory()->create(['name' => 'Foghorn Lecturer', 'email' => 'foghorn.lecturer@example.com']);
        $this->lecturer->assignRole('lecturer');
        $this->lecturer->managedRooms()->attach($this->lab, ['created_by' => $this->lecturer->id]);

        $this->admin = User::factory()->create(['name' => 'Foghorn Admin', 'email' => 'foghorn.admin@example.com']);
        $this->admin->assignRole('admin');

        $this->clients = [
            ['hostname' => 'lab1-pc01', 'user' => 'EXAMPLE\\jsmith', 'online' => true, 'ip' => '10.20.30.41',
                'os' => 'Windows 11 Pro', 'version' => '1.3.0', 'last_seen' => now()->toIso8601String()],
        ];

        $this->actingAs($this->lecturer);
    });

    it('lists the rooms a lecturer manages on the home page', function () {
        visit('/')
            ->assertSee('Lab 1')
            ->assertDontSee('Library')
            ->assertNoJavaScriptErrors();
    });

    it('sends an alert to a room from its page', function () {
        Http::fake([
            FOGHORN_BROWSER_URL.'/api/clients' => Http::response($this->clients),
            FOGHORN_BROWSER_URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a1'], 'online_reach' => 1], 201),
            FOGHORN_BROWSER_URL.'/*' => Http::response([]),
        ]);

        visit(route('rooms.show', $this->lab))
            ->assertSee('Foghorn alerts')
            ->assertSee('1 of 2 on now')
            ->assertPresent('[data-pest="foghorn-alert-form"]')
            ->fill('title', 'Eyes to the front')
            ->press('Send alert')
            ->assertSee('Alert sent to Lab 1: on 1 computer now.')
            ->assertNoJavaScriptErrors();

        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/api/alerts')
            && $r['title'] === 'Eyes to the front'
            && array_column($r['target']['rules'], 'pattern') === ['LAB1-PC01', 'LAB1-PC02']);
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert', 'actor_id' => $this->lecturer->id, 'target_room_id' => $this->lab->id]);
    });

    it('locks a room from its page and unlocks it from the locks page', function () {
        Http::fake([
            FOGHORN_BROWSER_URL.'/api/locks' => Http::response(['lock' => ['id' => 'l1'], 'online_reach' => 2], 201),
            FOGHORN_BROWSER_URL.'/api/locks/l1/unlock' => Http::response(['lock' => ['id' => 'l1']]),
            FOGHORN_BROWSER_URL.'/*' => Http::response([]),
        ]);

        visit(route('rooms.show', $this->lab))
            ->fill('lock_message', 'Exam starting')
            ->press('Lock every screen in this room')
            ->assertSee('Screens of Lab 1 locked for')
            ->assertSee('Unlock now');

        $lock = FoghornAction::where('kind', FoghornAction::LOCK)->sole();
        expect($lock->foghorn_id)->toBe('l1')
            ->and($lock->isActiveLock())->toBeTrue();

        visit(route('locks.index'))
            ->assertSee('Lab 1')
            ->assertSee('Exam starting')
            ->press('Unlock now')
            ->assertSee('Screens of Lab 1 unlocked.')
            ->assertNoJavaScriptErrors();

        expect($lock->fresh()->isActiveLock())->toBeFalse();
    });

    it('says when a lock had already ended, and refuses other people and other kinds', function () {
        Http::fake();
        $ended = FoghornAction::create([
            'kind' => FoghornAction::LOCK, 'foghorn_id' => 'old', 'user_id' => $this->lecturer->id, 'target_type' => 'rooms',
            'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id], 'ends_at' => now()->subMinute(),
        ]);
        $alert = FoghornAction::create([
            'kind' => FoghornAction::ALERT, 'foghorn_id' => 'a1', 'user_id' => $this->lecturer->id, 'title' => 'Hello',
            'target_type' => 'rooms', 'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id],
        ]);

        $this->post(route('locks.unlock', $ended))->assertSessionHas('success', 'The lock on Lab 1 had already ended.');
        $this->post(route('locks.unlock', $alert))->assertNotFound();

        $stranger = User::factory()->create();
        $stranger->assignRole('lecturer');
        $this->actingAs($stranger)->post(route('locks.unlock', $ended))->assertForbidden();
        Http::assertNothingSent();
    });

    it('shows a computer and sends it an alert and a lock', function () {
        Http::fake([
            FOGHORN_BROWSER_URL.'/api/clients' => Http::response($this->clients),
            FOGHORN_BROWSER_URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a9'], 'online_reach' => 1], 201),
            FOGHORN_BROWSER_URL.'/api/locks' => Http::response(['lock' => ['id' => 'l9'], 'online_reach' => 1], 201),
            FOGHORN_BROWSER_URL.'/*' => Http::response([]),
        ]);

        visit(route('rooms.computer', [$this->lab, 'LAB1-PC01']))
            ->assertSee('EXAMPLE\\jsmith')
            ->assertSee('10.20.30.41')
            ->assertSee('Windows 11 Pro')
            ->assertPresent('[data-pest="computer-alert-form"]')
            ->assertPresent('[data-pest="computer-lock-form"]')
            ->fill('title', 'Please log off')
            ->press('Send to LAB1-PC01')
            ->assertSee('Alert sent to LAB1-PC01 in Lab 1: on 1 computer now.')
            ->press('Lock LAB1-PC01')
            ->assertSee('Screens of LAB1-PC01 in Lab 1 locked for')
            ->assertNoJavaScriptErrors();

        $only = ['rules' => [['field' => 'hostname', 'pattern' => 'LAB1-PC01']]];
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/api/alerts') && $r['target'] === $only);
        Http::assertSent(fn (Request $r): bool => str_ends_with($r->url(), '/api/locks') && $r['target'] === $only);
    });

    it('does not reach computers outside the room or rooms the user does not manage', function () {
        Http::fake();

        $this->get(route('rooms.computer', [$this->lab, 'LIB-PC01']))->assertNotFound();
        $this->post(route('rooms.computer.alert', [$this->lab, 'LIB-PC01']), ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertNotFound();
        $this->post(route('rooms.foghorn.alert', $this->library), ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertForbidden();
        Http::assertNothingSent();
    });

    it('sends to several rooms from the Send page and keeps a history that can be recalled', function () {
        $this->lecturer->managedRooms()->attach($this->library, ['created_by' => $this->lecturer->id]);
        Http::fake([
            FOGHORN_BROWSER_URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a7'], 'online_reach' => 3], 201),
            FOGHORN_BROWSER_URL.'/api/alerts/a7' => Http::response([
                'id' => 'a7', 'status' => 'active',
                'spec' => ['title' => 'Are you out?', 'level' => 'critical', 'display' => 'fullscreen', 'require_ack' => true],
                'totals' => ['sent' => 3, 'displayed' => 2, 'acked' => 1, 'responses' => ["I'm out" => 1]],
                'deliveries' => [['hostname' => 'LAB1-PC01', 'user' => 'jsmith', 'displayed_at' => now()->toIso8601String(), 'response' => "I'm out"]],
            ]),
            FOGHORN_BROWSER_URL.'/api/alerts/a7/recall' => Http::response(['id' => 'a7', 'status' => 'recalled']),
            FOGHORN_BROWSER_URL.'/*' => Http::response([]),
        ]);

        visit(route('alerts.create'))
            ->assertSee('Lab 1')
            ->assertSee('Library')
            ->assertPresent('[data-pest="send-alert-form"]')
            ->assertNoJavaScriptErrors();

        $this->post(route('alerts.store'), [
            'audience' => 'rooms', 'rooms' => [$this->lab->id, $this->library->id],
            'title' => 'Are you out?', 'level' => 'critical', 'display' => 'fullscreen',
        ])->assertSessionHas('success', 'Alert sent to Lab 1 and Library: on 3 computers now.');
        $alert = FoghornAction::where('kind', FoghornAction::ALERT)->sole();

        visit(route('alerts.index'))
            ->assertSee('Are you out?')
            ->assertPresent('[data-pest="alert-history"]');

        visit(route('alerts.show', $alert))
            ->assertPresent('[data-pest="alert-totals"]')
            ->assertSee('jsmith')
            ->assertSee("I'm out")
            ->assertSee('Recall')
            ->assertNoJavaScriptErrors();

        $this->post(route('alerts.recall', $alert))->assertSessionHas('success', 'Recalled "Are you out?" from Lab 1 and Library.');
        expect($alert->fresh()->finished_at)->not->toBeNull();
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_recall', 'target_room_id' => $this->lab->id]);
    });

    it('shows Foghorn being unreachable on an alert, and guards who may see it', function () {
        Http::fake([FOGHORN_BROWSER_URL.'/*' => fn () => throw new ConnectionException('refused')]);
        $alert = FoghornAction::create([
            'kind' => FoghornAction::ALERT, 'foghorn_id' => 'a1', 'user_id' => $this->lecturer->id, 'title' => 'Hello',
            'target_type' => 'rooms', 'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id],
        ]);
        $lock = FoghornAction::create([
            'kind' => FoghornAction::LOCK, 'foghorn_id' => 'l1', 'user_id' => $this->lecturer->id, 'target_type' => 'rooms',
            'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id], 'ends_at' => now()->addMinutes(5),
        ]);

        visit(route('alerts.show', $alert))
            ->assertSee('Hello')
            ->assertNoJavaScriptErrors();

        $this->get(route('alerts.show', $lock))->assertNotFound();
        $this->post(route('alerts.recall', $lock))->assertNotFound();

        $stranger = User::factory()->create();
        $stranger->assignRole('lecturer');
        $this->actingAs($stranger)->get(route('alerts.show', $alert))->assertForbidden();
        $this->actingAs($stranger)->post(route('alerts.recall', $alert))->assertForbidden();
    });

    it('locks from the Send page, and only admins may reach every computer', function () {
        Http::fake([FOGHORN_BROWSER_URL.'/api/locks' => Http::response(['lock' => ['id' => 'l2'], 'online_reach' => 40], 201)]);
        $everyone = ['audience' => 'everyone', 'duration_minutes' => 5, 'mode' => 'blank'];

        $this->post(route('alerts.lock'), $everyone)->assertForbidden();
        $this->post(route('alerts.lock'), ['audience' => 'rooms', 'rooms' => [$this->lab->id, 999999], 'duration_minutes' => 5, 'mode' => 'blank'])
            ->assertForbidden();
        $this->post(route('alerts.store'), ['audience' => 'rooms', 'rooms' => [$this->library->id], 'title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertForbidden();

        $this->actingAs($this->admin)->post(route('alerts.lock'), $everyone)
            ->assertRedirect(route('locks.index'))
            ->assertSessionHas('success', 'Screens of every computer locked for 5 minutes: 40 computers on now.');

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r): bool => $r['target'] === ['all' => true]);
    });

    it('creates, pauses, runs and deletes a weekly schedule', function () {
        $schedule = ['id' => 's1', 'name' => 'Home time', 'enabled' => true, 'days' => [1, 2, 3, 4, 5], 'time' => '15:50', 'once' => '',
            'spec' => ['title' => 'Save your work', 'target' => ['rules' => []]], 'next_run' => now()->addDay()->toIso8601String()];
        Http::fake([
            FOGHORN_BROWSER_URL.'/api/schedules/s1/run' => Http::response(['alert' => ['id' => 'a5', 'spec' => ['title' => 'Save your work']]], 201),
            FOGHORN_BROWSER_URL.'/api/schedules/s1' => Http::response(['ok' => true]),
            FOGHORN_BROWSER_URL.'/api/schedules' => fn (Request $r) => $r->method() === 'POST'
                ? Http::response($schedule, 201)
                : Http::response([$schedule]),
            FOGHORN_BROWSER_URL.'/*' => Http::response([]),
        ]);

        visit(route('schedules.index'))
            ->assertPresent('[data-pest="schedule-form"]')
            ->fill('name', 'Home time')
            ->check('rooms[]', (string) $this->lab->id)
            ->check('days[]', '1')
            ->fill('title', 'Save your work')
            ->press('Schedule')
            ->assertSee('Scheduled "Home time" for Lab 1.')
            ->assertPresent('[data-pest="schedules"]')
            ->press('Pause')
            ->assertSee('"Home time" paused.')
            ->press('Send now')
            ->assertSee('Sent "Home time" to Lab 1 now.')
            ->assertNoJavaScriptErrors();

        Http::assertSent(fn (Request $r): bool => $r->method() === 'POST' && str_ends_with($r->url(), '/api/schedules')
            && $r['spec']['title'] === 'Save your work'
            && array_column($r['spec']['target']['rules'], 'pattern') === ['LAB1-PC01', 'LAB1-PC02']);
        Http::assertSent(fn (Request $r): bool => $r->method() === 'PUT' && $r['enabled'] === false);
        $this->assertDatabaseHas('foghorn_actions', ['kind' => 'alert', 'foghorn_id' => 'a5', 'user_id' => $this->lecturer->id]);

        $action = FoghornAction::where('kind', FoghornAction::SCHEDULE)->sole();
        $this->delete(route('schedules.destroy', $action))->assertSessionHas('success', 'Deleted the schedule "Home time".');
        expect($action->fresh()->finished_at)->not->toBeNull();

        // A finished schedule cannot be touched again.
        $this->post(route('schedules.run', $action))->assertNotFound();
    });

    it('schedules a one-off alert for every computer as an admin', function () {
        Http::fake([FOGHORN_BROWSER_URL.'/api/schedules' => Http::response(['id' => 's2'], 201)]);
        $form = ['audience' => 'everyone', 'when' => 'once', 'once' => now()->addDay()->format('Y-m-d\TH:i'),
            'title' => 'Closing early', 'level' => 'info', 'display' => 'corner'];

        $this->post(route('schedules.store'), $form)->assertForbidden();
        $this->post(route('schedules.store'), ['audience' => 'rooms', 'rooms' => [999999], 'when' => 'once'] + $form)->assertForbidden();

        $this->actingAs($this->admin)->post(route('schedules.store'), $form)
            ->assertSessionHas('success', 'Scheduled "Closing early" for every computer.');

        Http::assertSent(fn (Request $r): bool => $r['spec']['target'] === ['all' => true] && filled($r['once']));
        $this->assertDatabaseHas('foghorn_actions', ['kind' => 'schedule', 'foghorn_id' => 's2', 'target_type' => 'everyone']);
    });

    it('reports Foghorn errors on every schedule action', function () {
        $action = FoghornAction::create([
            'kind' => FoghornAction::SCHEDULE, 'foghorn_id' => 's1', 'user_id' => $this->lecturer->id, 'title' => 'Home time',
            'target_type' => 'rooms', 'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id],
        ]);
        Http::fake([FOGHORN_BROWSER_URL.'/*' => Http::response(['error' => 'server_error', 'message' => 'Foghorn broke.'], 500)]);

        visit(route('schedules.index'))
            ->assertSee('Home time')
            ->assertSee('Foghorn broke.');

        $this->post(route('schedules.store'), [
            'audience' => 'rooms', 'rooms' => [$this->lab->id], 'when' => 'weekly', 'days' => [1], 'time' => '09:00',
            'title' => 'Morning', 'level' => 'info', 'display' => 'corner',
        ])->assertSessionHasErrors(['foghorn' => 'Foghorn did not save the schedule: Foghorn broke.']);
        $this->post(route('schedules.toggle', $action))->assertSessionHasErrors(['foghorn' => 'Foghorn did not change the schedule: Foghorn broke.']);
        $this->post(route('schedules.run', $action))->assertSessionHasErrors(['foghorn' => 'Foghorn did not send it: Foghorn broke.']);
        $this->delete(route('schedules.destroy', $action))->assertSessionHasErrors(['foghorn' => 'Foghorn did not delete the schedule: Foghorn broke.']);

        expect($action->fresh()->finished_at)->toBeNull();
    });

    it('clears a schedule that Foghorn no longer has', function () {
        $gone = fn (string $id) => FoghornAction::create([
            'kind' => FoghornAction::SCHEDULE, 'foghorn_id' => $id, 'user_id' => $this->lecturer->id, 'title' => "Schedule {$id}",
            'target_type' => 'rooms', 'target_label' => 'Lab 1', 'room_ids' => [$this->lab->id],
        ]);
        $toggled = $gone('t1');
        $deleted = $gone('d1');
        Http::fake([
            FOGHORN_BROWSER_URL.'/api/schedules' => Http::response([]),
            FOGHORN_BROWSER_URL.'/api/schedules/d1' => Http::response(['error' => 'not_found', 'message' => 'No such schedule.'], 404),
        ]);

        $this->post(route('schedules.toggle', $toggled))->assertSessionHasErrors(['foghorn' => 'That schedule no longer exists in Foghorn.']);
        $this->delete(route('schedules.destroy', $deleted))->assertSessionHas('success');

        expect($toggled->fresh()->finished_at)->not->toBeNull()
            ->and($deleted->fresh()->finished_at)->not->toBeNull();

        $stranger = User::factory()->create();
        $stranger->assignRole('lecturer');
        $this->actingAs($stranger)->post(route('schedules.run', $gone('x1')))->assertForbidden();
    });

    it('shows the pages without Foghorn set up', function () {
        app(FoghornSettings::class)->forget();
        Http::fake();

        visit(route('rooms.show', $this->lab))
            ->assertSee('Foghorn is not connected yet.')
            ->assertMissing('[data-pest="foghorn-alert-form"]');

        visit(route('schedules.index'))->assertPresent('[data-pest="schedules"]');

        Http::assertNothingSent();
    });
});
