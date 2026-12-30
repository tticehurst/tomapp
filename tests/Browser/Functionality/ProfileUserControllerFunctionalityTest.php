<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

describe("profile user controller functionality", function () {
    beforeEach(function () {
        $user = User::factory()->create([
            "name" => "Profile Owner",
            "email" => "profile.owner@example.com",
            "password" => "original-password"
        ]);

        $this->actingAs($user);
    });

    it("updates the owner profile and password from the profile form", function () {
        $user = User::where("email", "profile.owner@example.com")->firstOrFail();

        visit("/profile")
            ->click('button:has-text("Edit Profile")')
            ->fill('input[name="name"]', "Updated Profile Owner")
            ->fill('input[name="email"]', "updated.profile.owner@example.com")
            ->fill('input[name="profile_icon"]', "https://avatars.example.test/profile.png")
            ->fill('input[name="password"]', "updated-password")
            ->click('form[action*="/profile/' . $user->id . '"] button[type="submit"]')
            ->assertNoJavaScriptErrors();

        $user->refresh();

        expect($user->name)
            ->toBe("Updated Profile Owner")
            ->and($user->email)
            ->toBe("updated.profile.owner@example.com")
            ->and($user->profile_icon)
            ->toBe("https://avatars.example.test/profile.png")
            ->and(Hash::check("updated-password", $user->password))
            ->toBeTrue();
    });

    it("leaves the owner password unchanged when the password field is blank", function () {
        $user = User::where("email", "profile.owner@example.com")->firstOrFail();
        $originalPassword = $user->password;

        visit("/profile")
            ->click('button:has-text("Edit Profile")')
            ->fill('input[name="name"]', "Profile Owner With Unchanged Password")
            ->fill('input[name="profile_icon"]', "https://avatars.example.test/profile.png")
            ->click('form[action*="/profile/' . $user->id . '"] button[type="submit"]')
            ->assertNoJavaScriptErrors();

        expect($user->fresh()->name)
            ->toBe("Profile Owner With Unchanged Password")
            ->and($user->fresh()->password)
            ->toBe($originalPassword);
    });

    it("lets an admin edit another local user without exposing password editing", function () {
        $admin = User::factory()->create([
            "name" => "Profile Editor Admin",
            "email" => "profile.editor.admin@example.com"
        ]);
        $admin->assignRole("admin");

        $target = User::factory()->create([
            "name" => "Profile Edit Target",
            "email" => "profile.edit.target@example.com"
        ]);

        $this->actingAs($admin);

        visit("/admin/user/" . $target->id . "/edit")
            ->click('button:has-text("Edit Profile")')
            ->assertMissing('input[name="password"]')
            ->fill('input[name="name"]', "Profile Target Edited By Admin")
            ->fill('input[name="profile_icon"]', "https://avatars.example.test/admin-edited.png")
            ->click('form[action*="/profile/' . $target->id . '"] button[type="submit"]')
            ->assertNoJavaScriptErrors();

        expect($target->fresh()->name)
            ->toBe("Profile Target Edited By Admin")
            ->and($target->fresh()->profile_icon)
            ->toBe("https://avatars.example.test/admin-edited.png");
    });

    it("allows an LDAP user to update only the profile icon", function () {
        $ldapUser = User::factory()->create([
            "name" => "LDAP Profile Owner",
            "email" => "ldap.profile.owner@example.com",
            "ldap" => true,
            "ldap_identifier" => "ldap-profile-owner"
        ]);
        $this->actingAs($ldapUser);

        visit("/profile")
            ->click('button:has-text("Edit Profile")')
            ->assertDisabled('input[name="name"]')
            ->assertDisabled('input[name="email"]')
            ->assertMissing('input[name="password"]')
            ->fill('input[name="profile_icon"]', "https://avatars.example.test/ldap-profile.png")
            ->click('form[action*="/profile/' . $ldapUser->id . '"] button[type="submit"]')
            ->assertNoJavaScriptErrors();

        expect($ldapUser->fresh()->name)
            ->toBe("LDAP Profile Owner")
            ->and($ldapUser->fresh()->email)
            ->toBe("ldap.profile.owner@example.com")
            ->and($ldapUser->fresh()->profile_icon)
            ->toBe("https://avatars.example.test/ldap-profile.png");
    });

    it("rejects an invalid profile icon and prevents editing another users profile", function () {
        $owner = User::where("email", "profile.owner@example.com")->firstOrFail();
        $otherUser = User::factory()->create();

        $this->actingAs($owner)
            ->patch(route("profile.update", $owner), [
                "name" => $owner->name,
                "email" => $owner->email,
                "profile_icon" => "not-a-url"
            ])
            ->assertSessionHasErrors("profile_icon");

        $this->patch(route("profile.update", $otherUser), [
            "name" => "Unauthorized Change",
            "email" => $otherUser->email,
            "profile_icon" => "https://avatars.example.test/unauthorized.png"
        ])->assertForbidden();

        $this->assertDatabaseHas("users", [
            "id" => $otherUser->id,
            "name" => $otherUser->name
        ]);
    });
});
