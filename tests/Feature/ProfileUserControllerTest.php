<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileUserControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_updating_non_ldap_user_all_fields(): void
    {
        $user = User::factory()->create([
            "ldap" => false
        ]);
        $email = fake()->unique()->safeEmail();
        $name = fake()->unique()->name();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $response = $this->patch(route("profile.update", $user), [
            "name" => $name,
            "email" => $email,
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "password" => "newpassword"
        ]);

        $response->assertRedirectBackWithoutErrors();
        $response->assertSessionHas("success", "Profile updated successfully!");

        $user->refresh();
        $this->assertEquals($name, $user->name);
        $this->assertEquals($email, $user->email);
        $this->assertEquals("https://avatars.laravel.cloud/testing", $user->profile_icon);
        $this->assertTrue(password_verify("newpassword", $user->password));
    }

    public function test_updating_non_ldap_user_keep_password_same(): void
    {
        $password = fake()->unique()->password(8);
        $user = User::factory()->create([
            "ldap" => false,
            "password" => bcrypt($password)
        ]);
        $email = fake()->unique()->safeEmail();
        $name = fake()->unique()->name();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $response = $this->patch(route("profile.update", $user), [
            "name" => $name,
            "email" => $email,
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "password" => null
        ]);

        $response->assertRedirectBackWithoutErrors();
        $response->assertSessionHas("success", "Profile updated successfully!");

        $user->refresh();
        $this->assertEquals($name, $user->name);
        $this->assertEquals($email, $user->email);
        $this->assertEquals("https://avatars.laravel.cloud/testing", $user->profile_icon);

        $this->assertEquals(Hash::check($password, $user->password), true);
    }

    public function test_updating_profile_icon_of_ldap_user(): void
    {
        $user = User::factory()->create([
            "ldap" => true
        ]);

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $response = $this->patch(route("profile.update", $user), [
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "ldap" => true
        ]);

        $response->assertRedirectBackWithoutErrors();
        $response->assertSessionHas("success", "Profile updated successfully!");

        $user->refresh();
        $this->assertEquals("https://avatars.laravel.cloud/testing", $user->profile_icon);
    }

    public function test_updating_incorrect_fields_of_ldap_user(): void
    {
        $user = User::factory()->create([
            "ldap" => true
        ]);

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $originalName = $user->name;
        $originalEmail = $user->email;

        $response = $this->patch(route("profile.update", $user), [
            "name" => "New Name",
            "email" => fake()->unique()->safeEmail(),
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "ldap" => true
        ]);

        $response->assertRedirectBackWithoutErrors();
        $response->assertSessionHas("success", "Profile updated successfully!");
        $user->refresh();
        $this->assertSame($originalName, $user->name);
        $this->assertSame($originalEmail, $user->email);
        $this->assertEquals("https://avatars.laravel.cloud/testing", $user->profile_icon);
    }

    public function test_profile_update_cannot_target_another_user(): void
    {
        $actor = User::factory()->create([
            "ldap" => false
        ]);
        $target = User::factory()->create([
            "ldap" => false
        ]);

        $response = $this->actingAs($actor)->patch(route("profile.update", $target), [
            "name" => "Updated actor",
            "email" => $target->email,
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "password" => null
        ]);

        $response->assertForbidden();
        $this->assertDatabaseHas("users", [
            "id" => $target->id,
            "name" => $target->name
        ]);
    }

    public function test_admin_can_update_another_users_profile(): void
    {
        $admin = User::factory()->create([
            "ldap" => false
        ]);
        $admin->assignRole("admin");
        $target = User::factory()->create([
            "ldap" => false
        ]);

        $response = $this->actingAs($admin)->patch(route("profile.update", $target), [
            "name" => "Updated user",
            "email" => $target->email,
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "password" => null
        ]);

        $response->assertRedirectBackWithoutErrors();
        $this->assertDatabaseHas("users", [
            "id" => $target->id,
            "name" => "Updated user"
        ]);
    }

    public function test_admin_cannot_change_another_users_password(): void
    {
        $admin = User::factory()->create([
            "ldap" => false
        ]);
        $admin->assignRole("admin");
        $target = User::factory()->create([
            "ldap" => false,
            "password" => "old-password"
        ]);

        $response = $this->actingAs($admin)->patch(route("profile.update", $target), [
            "name" => $target->name,
            "email" => $target->email,
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "password" => "new-password"
        ]);

        $response->assertRedirectBackWithoutErrors();
        $target->refresh();
        $this->assertTrue(password_verify("old-password", $target->password));
    }

    public function test_empty_profile_icon_is_replaced_with_default(): void
    {
        $user = User::factory()->create([
            "ldap" => false,
            "profile_icon" => "https://avatars.laravel.cloud/old-icon"
        ]);

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $response = $this->patch(route("profile.update", $user), [
            "name" => $user->name,
            "email" => $user->email,
            "profile_icon" => "",
            "password" => null
        ]);

        $response->assertRedirectBackWithoutErrors();
        $response->assertSessionHas("success", "Profile updated successfully!");

        $user->refresh();
        $this->assertEquals("https://avatars.laravel.cloud/{$user->email}", $user->profile_icon);
    }

    public function test_if_profile_shows_other_user_when_selected_by_admin(): void
    {
        $user = User::factory()->create()->assignRole("admin");
        $otherUser = User::factory()->create(["name" => "Other User"]);

        $response = $this->actingAs($user)
            ->get("/settings/users/{$otherUser->id}")
            ->assertSuccessful();
        $response->assertSee("Other User");
    }

    public function test_if_profile_shows_own_user_when_no_user_selected(): void
    {
        $user = User::factory()
            ->create(["name" => "Self User"])
            ->assignRole("admin");

        $response = $this->actingAs($user)
            ->get("/settings/users/{$user->id}")
            ->assertSuccessful();
        $response->assertSee("Self User");
    }
}
