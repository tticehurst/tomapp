<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Services\Foghorn\FoghornSettings;
use App\Services\RoomComputersService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use Tests\TestCase;

/** Who may send Foghorn alerts where: lecturers to their rooms, admins anywhere. */
class AlertPermissionsTest extends TestCase
{
    private const URL = 'http://foghorn.test:8080';

    private Room $lab1;

    private Room $lab2;

    private Room $library;

    protected function setUp(): void
    {
        parent::setUp();

        app(FoghornSettings::class)->save(self::URL, 'fh_test_token');

        $this->lab1 = Room::create(['room_name' => 'Lab 1', 'room_dn' => 'ou=lab1,ou=rooms,dc=test,dc=local', 'room_active' => true]);
        $this->lab2 = Room::create(['room_name' => 'Lab 2', 'room_dn' => 'ou=lab2,ou=rooms,dc=test,dc=local', 'room_active' => true]);
        $this->library = Room::create(['room_name' => 'Library', 'room_dn' => 'ou=library,ou=rooms,dc=test,dc=local', 'room_active' => true]);

        $computers = ['Lab 1' => ['LAB1-PC01', 'LAB1-PC02'], 'Lab 2' => ['LAB2-PC01'], 'Library' => ['LIB-PC01']];
        $this->mock(RoomComputersService::class, function (MockInterface $mock) use ($computers): void {
            $mock->shouldReceive('computerNames')->andReturnUsing(fn (Room $r) => collect($computers[$r->room_name] ?? []));
            $mock->shouldReceive('computerCount')->andReturnUsing(fn (Room $r) => count($computers[$r->room_name] ?? []));
        });

        Http::fake([self::URL.'/api/alerts' => Http::response(['alert' => ['id' => 'a1'], 'online_reach' => 3], 201)]);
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

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function alert(array $extra = []): array
    {
        return ['title' => 'Fire drill at 11:00', 'level' => 'warning', 'display' => 'center'] + $extra;
    }

    /** @return list<string> the hostnames of the last alert sent */
    private function sentHostnames(): array
    {
        $names = [];
        Http::assertSent(function (Request $r) use (&$names): bool {
            $names = array_column($r['target']['rules'] ?? [], 'pattern');

            return true;
        });

        return $names;
    }

    // ---- the Send alert page --------------------------------------------------

    public function test_a_lecturer_sees_only_their_own_rooms(): void
    {
        $this->actingAs($this->lecturer($this->lab1))->get(route('alerts.create'))
            ->assertOk()
            ->assertSee('Lab 1')
            ->assertDontSee('Lab 2')
            ->assertDontSee('Library')
            ->assertDontSee('Every computer');
    }

    public function test_an_admin_sees_every_room_and_can_choose_everyone(): void
    {
        $this->actingAs($this->admin())->get(route('alerts.create'))
            ->assertOk()
            ->assertSeeInOrder(['Lab 1', 'Lab 2', 'Library'])
            ->assertSee('Every computer');
    }

    public function test_someone_without_alert_permission_cannot_open_the_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('alerts.create'))->assertForbidden();
    }

    public function test_the_sidebar_link_shows_only_to_people_who_can_send(): void
    {
        $link = 'href="'.route('alerts.create', absolute: false).'"';
        $this->actingAs($this->lecturer())->get(route('welcome'))->assertSee($link, false);
        $this->actingAs(User::factory()->create())->get(route('welcome'))->assertDontSee($link, false);
    }

    // ---- sending ----------------------------------------------------------------

    public function test_a_lecturer_sends_to_several_of_their_rooms_at_once(): void
    {
        $lecturer = $this->lecturer($this->lab1, $this->lab2);

        $this->actingAs($lecturer)->post(route('alerts.store'), $this->alert([
            'audience' => 'rooms', 'rooms' => [$this->lab1->id, $this->lab2->id],
        ]))->assertSessionHas('success', 'Alert sent to Lab 1 and Lab 2: on 3 computers now.');

        $this->assertSame(['LAB1-PC01', 'LAB1-PC02', 'LAB2-PC01'], $this->sentHostnames());
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert', 'actor_id' => $lecturer->id, 'target_room_id' => $this->lab1->id]);
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert', 'actor_id' => $lecturer->id, 'target_room_id' => $this->lab2->id]);
    }

    public function test_a_lecturer_cannot_send_to_a_room_they_do_not_manage(): void
    {
        $this->actingAs($this->lecturer($this->lab1))->post(route('alerts.store'), $this->alert([
            'audience' => 'rooms', 'rooms' => [$this->lab1->id, $this->library->id],
        ]))->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_a_lecturer_cannot_send_to_every_computer(): void
    {
        $this->actingAs($this->lecturer($this->lab1))->post(route('alerts.store'), $this->alert(['audience' => 'everyone']))
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_an_admin_sends_to_every_computer(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('alerts.store'), $this->alert(['audience' => 'everyone']))
            ->assertSessionHas('success', 'Alert sent to every computer: on 3 computers now.');

        Http::assertSent(fn (Request $r): bool => $r['target'] === ['all' => true] && $r['title'] === 'Fire drill at 11:00');
        $this->assertDatabaseHas('logs', ['action' => 'foghorn_alert', 'actor_id' => $admin->id, 'target_room_id' => null]);
    }

    public function test_an_admin_sends_to_a_room_nobody_assigned_them(): void
    {
        $this->actingAs($this->admin())->post(route('alerts.store'), $this->alert([
            'audience' => 'rooms', 'rooms' => [$this->library->id],
        ]))->assertSessionHas('success', 'Alert sent to Library: on 3 computers now.');

        $this->assertSame(['LIB-PC01'], $this->sentHostnames());
    }

    public function test_choosing_no_rooms_is_an_error(): void
    {
        $this->actingAs($this->lecturer($this->lab1))->post(route('alerts.store'), $this->alert(['audience' => 'rooms']))
            ->assertSessionHasErrors(['rooms' => 'Choose at least one room.']);

        Http::assertNothingSent();
    }

    public function test_inactive_rooms_cannot_be_chosen(): void
    {
        $lecturer = $this->lecturer($this->lab1);
        $this->lab1->update(['room_active' => false]);

        $this->actingAs($lecturer)->post(route('alerts.store'), $this->alert([
            'audience' => 'rooms', 'rooms' => [$this->lab1->id],
        ]))->assertForbidden();
    }

    // ---- the room page ------------------------------------------------------------

    public function test_a_room_manager_without_a_role_can_see_the_room_but_not_send(): void
    {
        $user = User::factory()->create();
        $user->managedRooms()->attach($this->lab1, ['created_by' => $user->id]);

        $this->actingAs($user)->get(route('rooms.show', $this->lab1))
            ->assertOk()
            ->assertDontSee('Foghorn alerts');
        $this->actingAs($user)->post(route('rooms.foghorn.alert', $this->lab1), $this->alert())->assertForbidden();
        $this->actingAs($user)->post(route('rooms.foghorn.lock', $this->lab1), ['duration_minutes' => 5, 'mode' => 'blank'])
            ->assertForbidden();
    }

    public function test_an_admin_can_alert_and_lock_any_room_from_its_page(): void
    {
        $this->actingAs($this->admin())->get(route('rooms.show', $this->library))
            ->assertOk()
            ->assertSee('data-pest="foghorn-alert-form"', false)
            ->assertSee('data-pest="foghorn-lock-form"', false);
    }
}
