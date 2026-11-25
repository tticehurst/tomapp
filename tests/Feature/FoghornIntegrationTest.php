<?php

namespace Tests\Feature;

use App\Models\FoghornAction;
use App\Models\Meta;
use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornSettings;
use App\Services\RoomComputersService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

class FoghornIntegrationTest extends TestCase
{
    private const URL = 'http://foghorn.test:8080';

    private const TOKEN = 'fh_test_token_0123456789';

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    private function connect(): void
    {
        app(FoghornSettings::class)->save(self::URL, self::TOKEN);
    }

    /**
     * A room managed by a new lecturer, whose computers are PC-01 and PC-02.
     *
     * @return array{0: Room, 1: User}
     */
    private function managedRoom(bool $active = true): array
    {
        $room = Room::create(['room_name' => 'Lab 1', 'room_dn' => 'ou=lab1,ou=rooms,dc=test,dc=local', 'room_active' => $active]);
        $manager = User::factory()->create();
        $manager->assignRole('lecturer');
        $manager->managedRooms()->attach($room, ['created_by' => $manager->id]);

        $this->mock(RoomComputersService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('computerNames')->andReturn(collect(['PC-01', 'PC-02']));
            $mock->shouldReceive('computerCount')->andReturn(2);
            $mock->shouldReceive('cacheKey')->andReturn('k');
        });

        return [$room, $manager];
    }

    /** @param  list<string>  $scopes */
    private function fakeMe(array $scopes = ['send', 'lock', 'read']): void
    {
        Http::fake([
            self::URL.'/api/me' => Http::response([
                'user' => ['display_name' => 'tomapp', 'username' => 'token:tomapp'],
                'version' => '1.3.0', 'via_token' => true, 'scopes' => $scopes,
            ]),
            self::URL.'/api/clients' => Http::response([
                ['hostname' => 'PC-01', 'user' => 'jsmith', 'online' => true, 'ip' => '10.0.0.1', 'version' => '1.3.0', 'os' => 'Windows 11', 'last_seen' => now()->toIso8601String()],
                ['hostname' => 'PC-02', 'user' => '', 'online' => false, 'ip' => '10.0.0.2', 'version' => '1.3.0', 'os' => 'Windows 11', 'last_seen' => now()->subDay()->toIso8601String()],
            ]),
        ]);
    }

    private function activeLock(Room $room, User $by, string $foghornId): FoghornAction
    {
        return FoghornAction::create([
            'kind' => 'lock', 'foghorn_id' => $foghornId, 'user_id' => $by->id, 'target_type' => 'rooms',
            'target_label' => $room->room_name, 'room_ids' => [$room->id], 'ends_at' => now()->addMinutes(5),
        ]);
    }

    // ---- admin: connecting ---------------------------------------------------

    public function test_an_admin_connects_foghorn_and_the_token_is_stored_encrypted(): void
    {
        $this->fakeMe();

        $this->actingAs($this->admin())->from(route('admin'))
            ->patch(route('admin.foghorn.update'), ['foghorn_url' => self::URL.'/', 'foghorn_token' => self::TOKEN])
            ->assertRedirect(route('admin'))
            ->assertSessionHas('success', ['Foghorn connected as tomapp.']);

        $settings = app(FoghornSettings::class);
        $this->assertSame(self::URL, $settings->url());
        $this->assertSame(self::TOKEN, $settings->token());
        $this->assertStringNotContainsString(self::TOKEN, (string) Meta::get(FoghornSettings::TOKEN_KEY));
        Http::assertSent(fn (Request $r): bool => $r->url() === self::URL.'/api/me' && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN));
    }

    public function test_a_token_missing_scopes_is_saved_with_a_warning(): void
    {
        $this->fakeMe(['send']);

        $this->actingAs($this->admin())
            ->patch(route('admin.foghorn.update'), ['foghorn_url' => self::URL, 'foghorn_token' => self::TOKEN])
            ->assertSessionHas('success', fn (array $messages): bool => str_contains($messages[1] ?? '', 'missing the lock, read scopes'));
    }

    public function test_a_token_foghorn_rejects_is_not_saved(): void
    {
        Http::fake([self::URL.'/api/me' => Http::response(['error' => 'unauthorized', 'message' => 'Sign in first.'], 401)]);

        $this->actingAs($this->admin())
            ->patch(route('admin.foghorn.update'), ['foghorn_url' => self::URL, 'foghorn_token' => 'fh_wrong'])
            ->assertSessionHasErrors(['foghorn_url' => 'Not saved, because Foghorn did not accept the connection: Sign in first.']);

        $this->assertFalse(app(FoghornSettings::class)->isConfigured());
    }

    public function test_an_unreachable_localhost_address_explains_host_docker_internal(): void
    {
        Http::fake(['http://127.0.0.1:8081/*' => fn () => throw new ConnectionException('refused')]);

        $this->actingAs($this->admin())
            ->patch(route('admin.foghorn.update'), ['foghorn_url' => 'http://127.0.0.1:8081', 'foghorn_token' => self::TOKEN])
            ->assertSessionHasErrors('foghorn_url');

        $this->assertStringContainsString(
            'use http://host.docker.internal:8081 instead',
            (string) session('errors')->first('foghorn_url'),
        );
    }

    public function test_leaving_the_token_blank_keeps_the_saved_one(): void
    {
        $this->connect();
        $this->fakeMe();

        $this->actingAs($this->admin())
            ->patch(route('admin.foghorn.update'), ['foghorn_url' => 'http://foghorn.test:8080', 'foghorn_token' => ''])
            ->assertSessionHasNoErrors();

        $this->assertSame(self::TOKEN, app(FoghornSettings::class)->token());
    }

    public function test_the_admin_page_shows_the_connection(): void
    {
        $this->connect();
        $this->fakeMe();

        $this->actingAs($this->admin())->get(route('admin'))
            ->assertOk()
            ->assertSee('Connected as')
            ->assertSee('tomapp')
            ->assertDontSee(self::TOKEN);
    }

    public function test_the_admin_page_still_loads_when_foghorn_is_down(): void
    {
        $this->connect();
        Http::fake([self::URL.'/*' => fn () => throw new ConnectionException('refused')]);

        $this->actingAs($this->admin())->get(route('admin'))
            ->assertOk()
            ->assertSee('Not reachable');
    }

    public function test_an_admin_can_disconnect_foghorn(): void
    {
        $this->connect();

        $this->actingAs($this->admin())->delete(route('admin.foghorn.destroy'))->assertRedirect();

        $this->assertFalse(app(FoghornSettings::class)->isConfigured());
    }

    public function test_only_admins_can_connect_foghorn(): void
    {
        $this->actingAs(User::factory()->create())
            ->patch(route('admin.foghorn.update'), ['foghorn_url' => self::URL, 'foghorn_token' => self::TOKEN])
            ->assertForbidden();
    }

    // ---- room managers: alerts -----------------------------------------------

    public function test_a_manager_sends_an_alert_to_exactly_the_rooms_computers(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        Http::fake([self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a1'], 'online_reach' => 1], 201)]);

        $this->actingAs($manager)->from(route('rooms.show', $room))
            ->post(route('rooms.foghorn.alert', $room), [
                'title' => 'Eyes to the front', 'message' => 'Now, please.', 'level' => 'warning', 'display' => 'center',
                'require_ack' => '1', 'sound' => '0',
            ])
            ->assertRedirect(route('rooms.show', $room))
            ->assertSessionHas('success', 'Alert sent to Lab 1: on 1 computer now.');

        Http::assertSent(function (Request $r): bool {
            return $r->url() === self::URL.'/api/alerts'
                && $r['title'] === 'Eyes to the front'
                && $r['level'] === 'warning'
                && $r['display'] === 'center'
                && $r['require_ack'] === true
                && $r['target'] === ['rules' => [
                    ['field' => 'hostname', 'pattern' => 'PC-01'],
                    ['field' => 'hostname', 'pattern' => 'PC-02'],
                ]]
                && $r->hasHeader('Idempotency-Key');
        });
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert', 'actor_id' => $manager->id, 'target_room_id' => $room->id]);
    }

    public function test_foghorns_refusal_is_shown_to_the_sender(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        Http::fake([self::URL.'/api/alerts' => Http::response(['error' => 'forbidden', 'message' => 'This token cannot send alerts.'], 403)]);

        $this->actingAs($manager)
            ->post(route('rooms.foghorn.alert', $room), ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertSessionHasErrors(['foghorn' => 'Foghorn did not send the alert: This token cannot send alerts.']);
        $this->assertDatabaseMissing('logs', ['action' => 'foghorn_alert']);
    }

    public function test_nothing_is_sent_when_foghorn_is_not_set_up(): void
    {
        [$room, $manager] = $this->managedRoom();
        Http::fake();

        $this->actingAs($manager)
            ->post(route('rooms.foghorn.alert', $room), ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertSessionHasErrors('foghorn');
        Http::assertNothingSent();
    }

    public function test_someone_who_does_not_manage_the_room_cannot_send_to_it(): void
    {
        $this->connect();
        [$room] = $this->managedRoom();
        Http::fake();

        $this->actingAs(User::factory()->create())
            ->post(route('rooms.foghorn.alert', $room), ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_an_inactive_room_cannot_be_sent_to(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom(active: false);
        Http::fake();

        $this->actingAs($manager)
            ->post(route('rooms.foghorn.alert', $room), ['title' => 'Hi', 'level' => 'info', 'display' => 'corner'])
            ->assertForbidden();
        Http::assertNothingSent();
    }

    // ---- room managers: locks -------------------------------------------------

    public function test_a_manager_locks_and_unlocks_the_room(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        Http::fake([
            self::URL.'/api/locks' => Http::response(['lock' => ['id' => 'lock42'], 'online_reach' => 2], 201),
            self::URL.'/api/locks/lock42/unlock' => Http::response(['lock' => ['id' => 'lock42']]),
        ]);

        $this->actingAs($manager)
            ->post(route('rooms.foghorn.lock', $room), ['lock_message' => 'Eyes front', 'duration_minutes' => 10, 'mode' => 'freeze'])
            ->assertSessionHas('success', 'Screens of Lab 1 locked for 10 minutes: 2 computers on now.');

        Http::assertSent(fn (Request $r): bool => $r->url() === self::URL.'/api/locks'
            && $r['mode'] === 'freeze' && $r['duration_minutes'] === 10 && $r['message'] === 'Eyes front'
            && count($r['target']['rules']) === 2);
        $lock = FoghornAction::where('kind', 'lock')->sole();
        $this->assertSame('lock42', $lock->foghorn_id);
        $this->assertSame($manager->id, $lock->user_id);
        $this->assertSame([$room->id], $lock->room_ids);
        $this->assertTrue($lock->isActiveLock());

        $this->actingAs($manager)->post(route('locks.unlock', $lock))
            ->assertSessionHas('success', 'Screens of Lab 1 unlocked.');

        Http::assertSent(fn (Request $r): bool => $r->url() === self::URL.'/api/locks/lock42/unlock');
        $this->assertFalse($lock->fresh()->isActiveLock());
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_lock', 'target_room_id' => $room->id]);
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_unlock', 'target_room_id' => $room->id]);
    }

    public function test_unlocking_a_lock_that_already_ended_in_foghorn_clears_it(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        $lock = $this->activeLock($room, $manager, 'gone');
        Http::fake([self::URL.'/api/locks/gone/unlock' => Http::response(['error' => 'not_found', 'message' => 'No such lock.'], 404)]);

        $this->actingAs($manager)->post(route('locks.unlock', $lock))->assertSessionHas('success');

        $this->assertFalse($lock->fresh()->isActiveLock());
    }

    public function test_someone_else_cannot_lift_a_lock(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        $lock = $this->activeLock($room, $manager, 'lock42');
        Http::fake();

        $this->actingAs(User::factory()->create())->post(route('locks.unlock', $lock))->assertForbidden();
        Http::assertNothingSent();
    }

    // ---- the room page --------------------------------------------------------

    public function test_the_room_page_offers_alerts_and_shows_who_is_on(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        $this->fakeMe();

        $this->actingAs($manager)->get(route('rooms.show', $room))
            ->assertOk()
            ->assertSee('Foghorn alerts')
            ->assertSee('1 of 2 on now')
            ->assertSee('jsmith signed in')
            ->assertSee(route('rooms.computer', [$room, 'PC-01']))
            ->assertSee('data-pest="foghorn-alert-form"', false)
            ->assertSee('data-pest="foghorn-lock-form"', false);
    }

    public function test_the_room_page_offers_unlock_while_locked(): void
    {
        $this->connect();
        [$room, $manager] = $this->managedRoom();
        $this->fakeMe();
        $lock = $this->activeLock($room, $manager, 'lock42');

        $this->actingAs($manager)->get(route('rooms.show', $room))
            ->assertOk()
            ->assertSee('Unlock now')
            ->assertSee(route('locks.unlock', $lock));
    }

    public function test_the_room_page_says_when_foghorn_is_not_connected(): void
    {
        [$room, $manager] = $this->managedRoom();

        $this->actingAs($manager)->get(route('rooms.show', $room))
            ->assertOk()
            ->assertSee('Foghorn is not connected yet.')
            ->assertDontSee('data-pest="foghorn-alert-form"', false);
    }
}
