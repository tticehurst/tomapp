<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    private function actAsAdminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole("admin");

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        return $user;
    }

    public function test_index_function_returns_register_page_when_admin(): void
    {
        $this->actAsAdminUser();

        $response = $this->get(route("register"));

        $response->assertStatus(200);
        $response->assertViewIs("auth.register");
    }

    public function test_creating_user_with_valid_entries_returns_success(): void
    {
        $this->actAsAdminUser();

        $password = fake()->unique()->password(8);
        $email = fake()->unique()->safeEmail();

        $response = $this->post(route("register"), [
            "name" => fake()->unique()->name(),
            "email" => $email,
            "password" => $password,
            "password_confirmation" => $password
        ]);

        $response->assertRedirect(route("welcome"));
        $response->assertSessionHas("success", "Account created!");

        $this->assertDatabaseHas("users", [
            "email" => $email
        ]);
    }

    /** @return array<string, array{array<string, string>, string}> */
    public static function invalidRegistrationProvider(): array
    {
        return [
            "empty name" => [["name" => ""], "name"],
            "invalid email" => [["email" => "invalid-email"], "email"],
            "password too short" => [["password" => "short", "password_confirmation" => "short"], "password"],
            "password confirmation does not match" => [["password_confirmation" => "not-matching"], "password"]
        ];
    }

    /** @param array<string, string> $overrides */
    #[DataProvider("invalidRegistrationProvider")]
    public function test_creating_user_with_invalid_entries_returns_errors(array $overrides, string $invalidField): void
    {
        $this->actAsAdminUser();

        $password = fake()->unique()->password(8);

        $payload = [
            "name" => fake()->unique()->name(),
            "email" => fake()->unique()->safeEmail(),
            "password" => $password,
            "password_confirmation" => $password,
            ...$overrides
        ];

        $response = $this->post(route("register"), $payload);

        $response->assertSessionHasErrors([$invalidField]);
        $this->assertDatabaseMissing("users", ["email" => $payload["email"]]);
    }
}
