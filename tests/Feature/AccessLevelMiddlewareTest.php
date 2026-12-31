<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessLevelMiddlewareTest extends TestCase
{
    /**
     * A basic feature test example.
     */

    /**
     * Sign in a user with the given access level: 'none', 'admin' (role)
     * or 'inventory' (the "access inventory" permission).
     */
    protected function signInWithAccessLevel(string $level): User
    {
        $user = User::factory()->create([
            "email" => "first.last@example.com",
            "password" => bcrypt("password")
        ]);

        if ($user instanceof User) {
            match ($level) {
                "admin" => $user->assignRole("admin"),
                // "inventory" => $user->givePermissionTo("access:inventory"),
                default => null
            };

            $this->actingAs($user);
        }

        return $user;
    }

    // data providers

    /** @return array<string, array{string}> */
    public static function protectedUrisProvider(): array
    {
        return [
            "index" => ["/"],
            // "inventory page" => ["/inventory"],
            "settings page" => ["/settings"],
            "profile page" => ["/profile"]
        ];
    }

    /** @return array<string, array{string, string, int}> */
    public static function accessLevelProvider(): array
    {
        // todo: removed inventory stuff while the page is gone
        return [
            // "no access level: inventory is forbidden" => ["none", "/inventory", 403],
            "no access level: settings is forbidden" => ["none", "/settings", 403],
            "no access level: profile is allowed" => ["none", "/profile", 200],
            "admin role: settings is allowed" => ["admin", "/settings", 200]
            // "admin role: inventory is allowed" => ["admin", "/inventory", 200],
            // "inventory permission: inventory is allowed" => ["inventory", "/inventory", 200],
            // "inventory permission: admin is forbidden" => ["inventory", "/admin", 403]
        ];
    }

    // actual tests

    #[DataProvider("protectedUrisProvider")]
    public function test_unauthenticated_user_is_redirected_to_login(string $uri): void
    {
        $response = $this->get($uri);
        $response->assertStatus(302)->assertRedirectToRoute("login");
    }

    public function test_unauthenticated_user_can_get_login_page(): void
    {
        $response = $this->get("/login");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_get_register_page(): void
    {
        $response = $this->get("/register");
        $response->assertStatus(302);
    }

    #[DataProvider("accessLevelProvider")]
    public function test_authenticated_user_access_by_access_level(
        string $level,
        string $uri,
        int $expectedStatus
    ): void {
        $this->signInWithAccessLevel($level);

        $response = $this->get($uri);
        $response->assertStatus($expectedStatus);
    }
}
