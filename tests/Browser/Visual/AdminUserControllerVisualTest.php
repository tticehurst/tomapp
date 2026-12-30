<?php

use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Carbon::setTestNow("2026-01-01 12:00:00");

    $admin = User::factory()->create([
        "name" => "Admin User Visual Test",
        "email" => "admin.user.visual@example.com"
    ]);
    $admin->assignRole("admin");

    $this->actingAs($admin);
});

afterEach(function () {
    Carbon::setTestNow();
});

describe("visual regression tests - admin users", function () {
    it("shows user details and actions in the admin list", function () {
        $user = User::factory()->create([
            "name" => "Visual List User",
            "email" => "visual.list.user@example.com",
            "ldap" => true
        ]);

        visit("/admin")
            ->assertSee("List of tomapp users")
            ->assertSee("Visual List User")
            ->assertSee("visual.list.user@example.com")
            ->assertPresent('a[href*="/admin/user/' . $user->id . '/edit"]')
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("shows the role and room editing panels for the primary admin", function () {
        $admin = User::where("email", "admin.user.visual@example.com")->firstOrFail();
        $adminRole = Role::findByName("admin");
        Room::factory()->create([
            "room_name" => "Visual Room One",
            "room_description" => "First visual room."
        ]);
        Room::factory()->create([
            "room_name" => "Visual Room Two",
            "room_description" => "Second visual room."
        ]);

        visit("/admin/user/" . $admin->id . "/edit")
            ->click('button:has-text("Edit Roles")')
            ->click('button:has-text("Edit Rooms")')
            ->assertVisible('input[name="roles[]"][value="' . $adminRole->id . '"]')
            ->assertDisabled('input[name="roles[]"][value="' . $adminRole->id . '"]')
            ->assertPresent('input[name="rooms[]"]')
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("keeps the admin user list visible at mobile width", function () {
        User::factory()->create([
            "name" => "Mobile List User",
            "email" => "mobile.list.user@example.com"
        ]);

        visit("/admin")
            ->resize(375, 812)
            ->assertSee("Mobile List User")
            ->assertPresent('a[href*="/admin/user/"][href$="/edit"]')
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });
});
