<?php

use App\Models\Room;
use App\Models\User;
use Spatie\Permission\Models\Role;

describe("admin user controller functionality", function () {
    beforeEach(function () {
        $admin = User::factory()->create([
            "name" => "Admin User Controller Test",
            "email" => "admin.user.controller@example.com"
        ]);
        $admin->assignRole("admin");

        $this->actingAs($admin);
    });

    it("opens the edit page for a user from the admin area", function () {
        $user = User::factory()->create([
            "name" => "Edit Target User",
            "email" => "edit.target@example.com"
        ]);

        visit("/admin/user/" . $user->id . "/edit")
            ->assertSee("Edit Target User")
            ->assertSee("Edit Profile")
            ->assertNoJavaScriptErrors();
    });

    it("searches the admin user list by name and email", function () {
        User::factory()->create([
            "name" => "shared-token Name Match",
            "email" => "name.match@example.test"
        ]);
        User::factory()->create([
            "name" => "Email Match",
            "email" => "shared-token@example.test"
        ]);
        User::factory()->create([
            "name" => "Unmatched Admin User",
            "email" => "unmatched@example.test"
        ]);

        visit("/admin")
            ->fill('input[name="q"]', "shared-token")
            ->keys('input[name="q"]', ["Enter"])
            ->assertSee("shared-token Name Match")
            ->assertSee("shared-token@example.test")
            ->assertDontSee("Unmatched Admin User")
            ->assertNoJavaScriptErrors();
    });

    it("updates a user role from the edit page", function () {
        $user = User::factory()->create();
        $lecturerRole = Role::findByName("lecturer");

        visit("/admin/user/" . $user->id . "/edit")
            ->click('button:has-text("Edit Roles")')
            ->check('input[name="roles[]"][value="' . $lecturerRole->id . '"]')
            ->click('form[action*="/admin/user/' . $user->id . '/roles"] button[type="submit"]')
            ->assertNoJavaScriptErrors();

        expect($user->fresh()->hasRole("lecturer"))->toBeTrue();
    });

    it("keeps the first user in the admin role when no roles are submitted", function () {
        $admin = User::where("email", "admin.user.controller@example.com")->firstOrFail();

        $this->patch(route("settings.users.updateRoles", $admin), [])->assertSessionHas("success");

        expect((int) $admin->id)
            ->toBe(1)
            ->and($admin->fresh()->hasRole("admin"))
            ->toBeTrue();
    });

    it("updates room assignments by adding new rooms and detaching removed rooms", function () {
        $admin = User::where("email", "admin.user.controller@example.com")->firstOrFail();
        $user = User::factory()->create();
        $removedRoom = Room::factory()->create();
        $keptRoom = Room::factory()->create();
        $addedRoom = Room::factory()->create();
        $user->managedRooms()->attach($removedRoom->id, ["created_by" => $admin->id]);

        visit("/admin/user/" . $user->id . "/edit")
            ->click('button:has-text("Edit Rooms")')
            ->uncheck('input[name="rooms[]"][value="' . $removedRoom->id . '"]')
            ->check('input[name="rooms[]"][value="' . $keptRoom->id . '"]')
            ->check('input[name="rooms[]"][value="' . $addedRoom->id . '"]')
            ->click('form[action*="/admin/user/' . $user->id . '/rooms"] button[type="submit"]')
            ->assertNoJavaScriptErrors();

        $this->assertDatabaseMissing("room_managers", [
            "user_id" => $user->id,
            "room_id" => $removedRoom->id
        ]);
        $this->assertDatabaseHas("room_managers", [
            "user_id" => $user->id,
            "room_id" => $keptRoom->id
        ]);
        $this->assertDatabaseHas("room_managers", [
            "user_id" => $user->id,
            "room_id" => $addedRoom->id,
            "created_by" => $admin->id
        ]);
    });

    it("rejects empty and invalid room assignments", function () {
        $user = User::factory()->create();
        $url = route("admin.user.rooms", $user);

        $this->from("/admin/user/" . $user->id . "/edit")
            ->patch($url, ["rooms" => []])
            ->assertSessionHasErrors([
                "error" => "At least one room must be selected."
            ]);

        $this->from("/admin/user/" . $user->id . "/edit")
            ->patch($url, ["rooms" => [999999]])
            ->assertSessionHasErrors("rooms.0");
    });

    it("rejects attempts to delete the current admin and deletes another user", function () {
        $admin = User::where("email", "admin.user.controller@example.com")->firstOrFail();
        $target = User::factory()->create();

        $this->from("/admin")
            ->delete(route("settings.users.destroy", $admin))
            ->assertSessionHasErrors([
                "error" => "You cannot delete your own account."
            ]);

        $this->from("/admin")
            ->delete(route("settings.users.destroy", $target))
            ->assertRedirect(route("settings"))
            ->assertSessionHas("success", "User deleted successfully. ({$target->name})");

        $this->assertDatabaseMissing("users", ["id" => $target->id]);
        $this->assertDatabaseHas("users", ["id" => $admin->id]);
    });
});
