<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\User;
use Tests\TestCase;

class AdminRoomControllerTest extends TestCase
{
    private function admin(): User
    {
        $admin = User::factory()->create(['name' => 'Ada Admin']);
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_the_admin_page_lists_every_room_with_its_status_and_managers(): void
    {
        $admin = $this->admin();
        $room = Room::where('room_name', 'has_computers')->firstOrFail();
        $teacher = User::factory()->create(['name' => 'Terry Teacher']);
        $room->managedBy()->attach($teacher, ['created_by' => $admin->id]);
        Room::create(['room_name' => 'Old Lab', 'room_dn' => 'ou=old,ou=rooms,dc=test,dc=local', 'room_active' => false]);

        $this->actingAs($admin)->get(route('admin'))
            ->assertOk()
            ->assertSee('Manage rooms')
            ->assertSee('has_computers')
            ->assertSee('Terry Teacher')
            ->assertSee('1 computer')
            ->assertSeeInOrder(['has_computers', 'Old Lab'])
            ->assertSee('Inactive');
    }

    public function test_import_now_brings_in_rooms_from_ldap(): void
    {
        Room::query()->delete();

        $this->actingAs($this->admin())->from(route('admin'))->post(route('admin.rooms.import'))
            ->assertRedirect(route('admin'))
            ->assertSessionHas('success');

        $this->assertEqualsCanonicalizing(
            ['has_computers', 'has_computers_child_with_computers'],
            Room::pluck('room_name')->all(),
        );
    }

    public function test_a_room_can_be_deactivated_and_activated(): void
    {
        $admin = $this->admin();
        $room = Room::where('room_name', 'has_computers')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.rooms.active', $room), ['room_active' => 0])->assertRedirect();
        $this->assertFalse($room->fresh()->room_active);

        $this->actingAs($admin)->patch(route('admin.rooms.active', $room), ['room_active' => 1])->assertRedirect();
        $this->assertTrue($room->fresh()->room_active);
    }

    public function test_deactivating_sticks_through_the_next_import(): void
    {
        $admin = $this->admin();
        $room = Room::where('room_name', 'has_computers')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.rooms.active', $room), ['room_active' => 0]);
        $this->actingAs($admin)->post(route('admin.rooms.import'));

        $this->assertFalse($room->fresh()->room_active);
    }

    public function test_managers_are_replaced_with_the_chosen_people(): void
    {
        $admin = $this->admin();
        $room = Room::where('room_name', 'has_computers')->firstOrFail();
        [$keep, $drop, $add] = User::factory()->count(3)->create();
        $room->managedBy()->attach([$keep->id => ['created_by' => $admin->id], $drop->id => ['created_by' => $admin->id]]);

        $this->actingAs($admin)->patch(route('admin.rooms.managers', $room), ['managers' => [$keep->id, $add->id]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEqualsCanonicalizing([$keep->id, $add->id], $room->managedBy()->pluck('users.id')->all());
        $this->assertDatabaseHas('room_managers', ['room_id' => $room->id, 'user_id' => $add->id, 'created_by' => $admin->id]);
    }

    public function test_all_managers_can_be_removed(): void
    {
        $admin = $this->admin();
        $room = Room::where('room_name', 'has_computers')->firstOrFail();
        $room->managedBy()->attach(User::factory()->create(), ['created_by' => $admin->id]);

        $this->actingAs($admin)->patch(route('admin.rooms.managers', $room), [])->assertRedirect();

        $this->assertSame(0, $room->managedBy()->count());
    }

    public function test_people_who_are_not_admins_cannot_manage_rooms(): void
    {
        $room = Room::where('room_name', 'has_computers')->firstOrFail();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.rooms.import'))->assertForbidden();
        $this->actingAs($user)->patch(route('admin.rooms.active', $room), ['room_active' => 0])->assertForbidden();
        $this->actingAs($user)->patch(route('admin.rooms.managers', $room), ['managers' => [$user->id]])->assertForbidden();
        $this->assertTrue($room->fresh()->room_active);
    }
}
