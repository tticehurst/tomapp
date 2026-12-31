<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    public function test_ldap_user_cannot_become_local_by_spoofing_the_ldap_field(): void
    {
        $ldapUser = User::factory()->create([
            "ldap" => true,
            "email" => "ldap.user@example.com",
            "password" => null
        ]);

        $response = $this->actingAs($ldapUser)->patch(route("profile.update", $ldapUser), [
            "ldap" => "0",
            "name" => "Hacker",
            "email" => "attacker@example.com",
            "profile_icon" => "https://avatars.laravel.cloud/testing",
            "password" => "hacked-password"
        ]);

        $response->assertRedirectBackWithoutErrors();

        $ldapUser->refresh();
        $this->assertSame("ldap.user@example.com", $ldapUser->email);
        $this->assertNotSame("Hacker", $ldapUser->name);
        $this->assertNull($ldapUser->password);
    }

    /** @return array<string, array{string}> */
    public static function invalidProfileIconProvider(): array
    {
        return [
            "javascript scheme" => ["javascript:alert(1)"],
            "data scheme" => ["data:text/html,<script>alert(1)</script>"],
            "ftp scheme" => ["ftp://example.com/icon.png"],
            "file scheme" => ["file:///etc/passwd"],
            "not a url" => ["not-a-url"]
        ];
    }

    #[DataProvider("invalidProfileIconProvider")]
    public function test_profile_icon_must_be_http_or_https(string $profileIcon): void
    {
        $user = User::factory()->create(["ldap" => false]);

        $this->actingAs($user)
            ->patch(route("profile.update", $user), [
                "name" => $user->name,
                "email" => $user->email,
                "profile_icon" => $profileIcon
            ])
            ->assertSessionHasErrors("profile_icon");
    }

    public function test_access_admin_permission_alone_cannot_assign_roles(): void
    {
        $delegate = User::factory()->create(["ldap" => false]);
        $delegate->givePermissionTo("settings:users");
        $target = User::factory()->create(["ldap" => false]);

        $this->actingAs($delegate)
            ->patch(route("settings.users.updateRoles", $target), ["roles" => []])
            ->assertForbidden();
    }

    public function test_local_login_is_rate_limited(): void
    {
        $user = User::factory()->create(["ldap" => false]);
        RateLimiter::clear("login");

        for ($i = 0; $i < 5; $i++) {
            $this->post("/login", [
                "auth_type" => "local",
                "email" => $user->email,
                "password" => "wrong-password"
            ])->assertSessionHasErrors("email");
        }

        $this->post("/login", [
            "auth_type" => "local",
            "email" => $user->email,
            "password" => "wrong-password"
        ])->assertStatus(429);
    }
}
