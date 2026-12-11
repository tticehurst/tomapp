<?php

use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornSettings;
use App\Services\ImportLDAPRoomsService;
use App\Services\RoomComputersService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;

const ADMIN_FOGHORN_URL = 'http://foghorn.test:8080';

describe('admin rooms and foghorn functionality', function () {
    beforeEach(function () {
        $this->admin = User::factory()->create(['name' => 'Rooms Admin', 'email' => 'rooms.admin@example.com']);
        $this->admin->assignRole('admin');
        $this->actingAs($this->admin);

        $this->room = Room::where('room_name', 'has_computers')->firstOrFail();

        $this->fakeMe = function (array $scopes = ['send', 'lock', 'read'], bool $viaToken = true): void {
            Http::fake([
                ADMIN_FOGHORN_URL.'/api/me' => Http::response([
                    'user' => ['display_name' => 'tomapp', 'username' => 'token:tomapp'],
                    'version' => '1.3.0', 'via_token' => $viaToken, 'scopes' => $scopes,
                ]),
            ]);
        };
    });

    it('imports rooms from LDAP and deactivates one from the admin page', function () {
        Room::query()->delete();

        visit(route('admin'))
            ->assertPresent('[data-pest="admin-rooms"]')
            ->press('Import from LDAP now')
            ->assertSee('has_computers')
            ->assertSee('new')
            ->assertNoJavaScriptErrors();

        $room = Room::where('room_name', 'has_computers')->firstOrFail();

        visit(route('admin'))
            ->click('[data-pest="admin-room-'.$room->id.'"] button.btn-warning')
            ->assertSee('has_computers is now inactive.')
            ->assertNoJavaScriptErrors();

        expect($room->fresh()->room_active)->toBeFalse();
    });

    it('shows why a room import failed', function () {
        $this->mock(ImportLDAPRoomsService::class, fn (MockInterface $m) => $m->shouldReceive('import')
            ->andThrow(new RuntimeException('LDAP is down'))
            ->once());
        $this->post(route('admin.rooms.import'))->assertSessionHasErrors(['rooms' => 'The room import failed: LDAP is down']);

        $this->mock(ImportLDAPRoomsService::class, fn (MockInterface $m) => $m->shouldReceive('import')
            ->andReturn(['success' => false, 'message' => 'No rooms OU set.']));
        $this->post(route('admin.rooms.import'))->assertSessionHasErrors(['rooms' => 'No rooms OU set.']);

        $this->mock(ImportLDAPRoomsService::class, fn (MockInterface $m) => $m->shouldReceive('import')
            ->andReturn(['success' => true, 'message' => 'Nothing to import.']));
        $this->post(route('admin.rooms.import'))->assertSessionHas('success', 'Nothing to import.');
    });

    it('sets and clears the managers of a room', function () {
        [$keep, $add] = User::factory()->count(2)->create();
        $this->room->managedBy()->attach($keep, ['created_by' => $this->admin->id]);

        $this->patch(route('admin.rooms.managers', $this->room), ['managers' => [$keep->id, $add->id]])
            ->assertSessionHas('success', 'has_computers now has 2 managers.');
        expect($this->room->managedBy()->pluck('users.id')->all())->toEqualCanonicalizing([$keep->id, $add->id]);

        $this->patch(route('admin.rooms.managers', $this->room), [])
            ->assertSessionHas('success', 'has_computers now has 0 managers.');
        $this->patch(route('admin.rooms.active', $this->room), ['room_active' => 1])
            ->assertSessionHas('success', 'has_computers is now active.');
    });

    it('shows a room and its computers from LDAP to its manager', function () {
        $this->room->managedBy()->attach($this->admin, ['created_by' => $this->admin->id]);

        visit(route('rooms.show', $this->room))
            ->assertPresent('[data-pest="room-computers"]')
            ->assertSee('Foghorn is not connected yet.')
            ->assertNoJavaScriptErrors();

        visit('/')->assertSee('has_computers');
    });

    it('says when the directory cannot list a room\'s computers', function () {
        $this->mock(RoomComputersService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('computerNames')->andReturn(null);
            $mock->shouldReceive('computerCount')->andReturn(null);
        });

        visit(route('rooms.show', $this->room))
            ->assertPresent('[data-pest="computers-unavailable"]');
        $this->get(route('rooms.computer', [$this->room, 'ANY-PC']))->assertNotFound();
    });

    it('connects Foghorn from the admin page', function () {
        ($this->fakeMe)();

        visit(route('admin'))
            ->assertPresent('[data-pest="admin-foghorn"]')
            ->fill('foghorn_url', ADMIN_FOGHORN_URL.'/')
            ->fill('foghorn_token', 'fh_test_token')
            ->press('Test and save')
            ->assertSee('Foghorn connected as tomapp.')
            ->assertSee('Connected as')
            ->assertNoJavaScriptErrors();

        expect(app(FoghornSettings::class)->url())->toBe(ADMIN_FOGHORN_URL)
            ->and(app(FoghornSettings::class)->token())->toBe('fh_test_token');
        Http::assertSent(fn (Request $r): bool => $r->hasHeader('Authorization', 'Bearer fh_test_token'));
    });

    it('warns about missing scopes and keeps the saved token when left blank', function () {
        app(FoghornSettings::class)->save(ADMIN_FOGHORN_URL, 'fh_saved');
        ($this->fakeMe)(['send']);

        $this->patch(route('admin.foghorn.update'), ['foghorn_url' => ADMIN_FOGHORN_URL, 'foghorn_token' => ''])
            ->assertSessionHas('success', fn (array $messages): bool => str_contains($messages[1] ?? '', 'missing the lock, read scopes'));

        expect(app(FoghornSettings::class)->token())->toBe('fh_saved');
    });

    it('refuses a sign-in that is not an API token', function () {
        ($this->fakeMe)(viaToken: false);

        $this->patch(route('admin.foghorn.update'), ['foghorn_url' => ADMIN_FOGHORN_URL, 'foghorn_token' => 'not_a_token'])
            ->assertSessionHasErrors('foghorn_token');

        expect(app(FoghornSettings::class)->isConfigured())->toBeFalse();
    });

    it('refuses a token Foghorn rejects and explains an unreachable localhost', function () {
        Http::fake([
            ADMIN_FOGHORN_URL.'/*' => Http::response(['error' => 'unauthorized', 'message' => 'Sign in first.'], 401),
            'http://127.0.0.1:8081/*' => fn () => throw new ConnectionException('refused'),
        ]);
        $this->patch(route('admin.foghorn.update'), ['foghorn_url' => 'http://foghorn.test:8080', 'foghorn_token' => 'fh_wrong'])
            ->assertSessionHasErrors(['foghorn_url' => 'Not saved, because Foghorn did not accept the connection: Sign in first.']);
        $this->patch(route('admin.foghorn.update'), ['foghorn_url' => 'http://127.0.0.1:8081', 'foghorn_token' => 'fh_wrong'])
            ->assertSessionHasErrors('foghorn_url');
        expect((string) session('errors')->first('foghorn_url'))->toContain('use http://host.docker.internal:8081 instead');

        expect(app(FoghornSettings::class)->isConfigured())->toBeFalse();
    });

    it('shows when Foghorn is unreachable and disconnects it', function () {
        app(FoghornSettings::class)->save(ADMIN_FOGHORN_URL, 'fh_saved');
        Http::fake([ADMIN_FOGHORN_URL.'/*' => fn () => throw new ConnectionException('refused')]);

        visit(route('admin'))
            ->assertSee('Not reachable')
            ->assertNoJavaScriptErrors();

        $this->delete(route('admin.foghorn.destroy'))->assertSessionHas('success', 'Foghorn disconnected.');
        expect(app(FoghornSettings::class)->isConfigured())->toBeFalse();
    });
});
