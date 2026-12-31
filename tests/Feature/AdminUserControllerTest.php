<?php

namespace Tests\Feature;

use App\Models\Log;
use App\Models\Room;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUserControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_update_function_with_valid_entries(): void
    {
        $userAdmin = User::factory()->create()->assignRole("admin");

        $userNormal = User::factory()->create();
        $roleId = Role::where("name", "lecturer")->first()->id;

        if ($userAdmin instanceof User && $userNormal instanceof User) {
            $this->actingAs($userAdmin)->patch(route("settings.users.updateRoles", $userNormal), [
                "roles" => [$roleId]
            ]);

            $this->assertTrue($userNormal->hasRole("lecturer"));
        }
    }

    public function test_update_function_setting_same_values(): void
    {
        $userAdmin = User::factory()->create()->assignRole("admin");
        $userNormal = User::factory()->create();
        $startingRoleIds = $userNormal->roles->pluck("id")->toArray();

        if ($userAdmin instanceof User && $userNormal instanceof User) {
            $this->actingAs($userAdmin)->patch(route("settings.users.updateRoles", $userNormal), [
                "roles" => []
            ]);

            $this->assertTrue($userNormal->roles->pluck("id")->toArray() === $startingRoleIds);
        }
    }

    public function test_update_function_first_user_can_not_be_removed_as_admin(): void
    {
        $userAdmin = User::factory()->create()->assignRole("admin");

        if ($userAdmin instanceof User) {
            $this->actingAs($userAdmin)->patch(route("settings.users.updateRoles", parameters: $userAdmin), [
                "roles" => []
            ]);

            $this->assertTrue($userAdmin->hasRole("admin"));
        }
    }

    public function test_pagination_works_when_searching_for_users(): void
    {
        $userAdmin = User::factory()
            ->create(["name" => "user"])
            ->assignRole("admin");
        User::factory()
            ->count(10)
            ->create(["name" => "Another user" . fake()->unique()->numberBetween(1, 100)]);

        if ($userAdmin instanceof User) {
            $this->actingAs($userAdmin);
        }

        $response = $this->get(route("settings.users", ["q" => "User"]));

        $response->assertStatus(200);

        $response->assertViewHas("users", function ($users) {
            return $users->count() === 5 && $users->total() === 11;
        });
    }

    public function test_admin_can_delete_a_user_without_losing_audit_history(): void
    {
        $admin = User::factory()->create()->assignRole("admin");
        $target = User::factory()->create();
        $managedUser = User::factory()->create();
        $updatedUser = User::factory()->create();
        $updatedUser->forceFill(["updated_by" => $target->id])->saveQuietly();
        $room = Room::factory()->create();
        $managedUser->managedRooms()->attach($room, ["created_by" => $target->id]);
        $log = Log::factory()->create([
            "actor_id" => $target->id,
            "target_user_id" => $target->id
        ]);

        $this->actingAs($admin)
            ->delete(route("settings.users.destroy", $target))
            ->assertRedirect(route("settings.users"))
            ->assertSessionHas("success", "User deleted successfully. ({$target->name})");

        $this->assertDatabaseMissing("users", ["id" => $target->id]);
        $this->assertDatabaseHas("users", [
            "id" => $updatedUser->id,
            "updated_by" => null
        ]);
        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => null,
            "target_user_id" => null
        ]);
        $this->assertDatabaseHas("room_managers", [
            "user_id" => $managedUser->id,
            "room_id" => $room->id,
            "created_by" => null
        ]);
    }
}
