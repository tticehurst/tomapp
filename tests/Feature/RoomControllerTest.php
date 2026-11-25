<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use App\Services\RoomComputersService;
use Illuminate\Support\Collection;
use Mockery\MockInterface;
use Tests\TestCase;

class RoomControllerTest extends TestCase
{
    private function room(string $name, bool $active = true, string $dn = ''): Room
    {
        return Room::create([
            'room_name' => $name,
            'room_description' => "$name description",
            'room_dn' => $dn !== '' ? $dn : "ou=$name,ou=rooms,dc=test,dc=local",
            'room_active' => $active,
            'ldap_identifier' => fake()->uuid(),
        ]);
    }

    private function manager(Room ...$rooms): User
    {
        $user = User::factory()->create();
        foreach ($rooms as $room) {
            $user->managedRooms()->attach($room, ['created_by' => $user->id]);
        }

        return $user;
    }

    /** @param  array<string, list<string>|null>  $computersByRoom  room name => computer names, or null for "unavailable" */
    private function fakeComputers(array $computersByRoom): void
    {
        $this->mock(RoomComputersService::class, function (MockInterface $mock) use ($computersByRoom): void {
            $names = fn (Room $room): ?Collection => array_key_exists($room->room_name, $computersByRoom) && $computersByRoom[$room->room_name] !== null
                ? collect($computersByRoom[$room->room_name])
                : null;
            $mock->shouldReceive('computerNames')->andReturnUsing($names);
            $mock->shouldReceive('computerCount')->andReturnUsing(fn (Room $room): ?int => $names($room)?->count());
        });
    }

    public function test_home_lists_only_the_active_rooms_the_user_manages(): void
    {
        $lab = $this->room('Lab 1');
        $library = $this->room('Library');
        $retired = $this->room('Old Lab', active: false);
        $this->room('Someone elses room');
        $user = $this->manager($lab, $library, $retired);
        $this->fakeComputers(['Lab 1' => ['PC-01', 'PC-02'], 'Library' => ['LIB-01']]);

        $this->actingAs($user)->get(route('welcome'))
            ->assertOk()
            ->assertSeeInOrder(['Lab 1', '2 computers', 'Library', '1 computer'])
            ->assertSee(route('rooms.show', $lab))
            ->assertDontSee('Old Lab')
            ->assertDontSee('Someone elses room');
    }

    public function test_home_says_when_the_user_manages_no_rooms(): void
    {
        $this->fakeComputers([]);

        $this->actingAs(User::factory()->create())->get(route('welcome'))
            ->assertOk()
            ->assertSee("You don't manage any rooms yet.", false);
    }

    public function test_home_still_loads_when_computers_cannot_be_read(): void
    {
        $user = $this->manager($this->room('Lab 1'));
        $this->fakeComputers(['Lab 1' => null]);

        $this->actingAs($user)->get(route('welcome'))
            ->assertOk()
            ->assertSee('Lab 1')
            ->assertSee('Computers unavailable');
    }

    public function test_a_manager_sees_the_computers_in_their_room(): void
    {
        $lab = $this->room('Lab 1');
        $this->fakeComputers(['Lab 1' => ['PC-01', 'PC-02']]);

        $this->actingAs($this->manager($lab))->get(route('rooms.show', $lab))
            ->assertOk()
            ->assertSee('Lab 1')
            ->assertSee('2 computers')
            ->assertSeeInOrder(['PC-01', 'PC-02']);
    }

    public function test_a_room_page_says_when_computers_cannot_be_read(): void
    {
        $lab = $this->room('Lab 1');
        $this->fakeComputers(['Lab 1' => null]);

        $this->actingAs($this->manager($lab))->get(route('rooms.show', $lab))
            ->assertOk()
            ->assertSee('could not be read from the directory');
    }

    public function test_someone_who_does_not_manage_a_room_cannot_open_it(): void
    {
        $lab = $this->room('Lab 1');
        $this->fakeComputers(['Lab 1' => []]);

        $this->actingAs(User::factory()->create())->get(route('rooms.show', $lab))
            ->assertForbidden();
    }

    public function test_an_admin_can_open_any_room(): void
    {
        $lab = $this->room('Lab 1');
        $this->fakeComputers(['Lab 1' => ['PC-01']]);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)->get(route('rooms.show', $lab))
            ->assertOk()
            ->assertSee('PC-01');
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get(route('rooms.show', $this->room('Lab 1')))->assertRedirect(route('login'));
    }

    public function test_rooms_are_imported_from_the_openldap_mock(): void
    {
        // TestCase imports from the mock directory. Before entryUUID was
        // requested explicitly, OpenLDAP rooms had no guid and were all skipped.
        $this->assertEqualsCanonicalizing(
            ['has_computers', 'has_computers_child_with_computers'],
            Room::pluck('room_name')->all(),
        );
    }

    public function test_the_service_counts_only_computers_directly_in_the_room(): void
    {
        $service = app(RoomComputersService::class);
        $parent = Room::where('room_name', 'has_computers')->firstOrFail();
        $child = Room::where('room_name', 'has_computers_child_with_computers')->firstOrFail();

        $this->assertSame(['pc under has_computers room directly'], $service->computerNames($parent)?->all());
        $this->assertSame(['pc under has_computers room indirectly'], $service->computerNames($child)?->all());
    }

    public function test_the_service_returns_null_for_a_room_without_an_ou(): void
    {
        $room = new Room(['room_name' => 'No OU', 'room_dn' => '']);

        $this->assertNull(app(RoomComputersService::class)->computerNames($room));
    }
}
