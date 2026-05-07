<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    private function actAsAdminUser(): User
    {
        $user = User::factory()->create();
        $user->accessLevel->access_admin = 1;
        $user->accessLevel->save();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        return $user;
    }

    public function test_index_function_returns_register_page_when_admin(): void
    {
        $this->actAsAdminUser();

        $response = $this->get(route('register'));

        $response->assertStatus(200);
        $response->assertViewIs('auth.register');
    }

    public function test_creating_user_with_valid_entries_returns_success(): void
    {
        $this->actAsAdminUser();

        $password = fake()->unique()->password(8);
        $email = fake()->unique()->safeEmail();

        $response = $this->post(route('register'), [
            'name' => fake()->unique()->name(),
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        $response->assertRedirect(route('welcome'));
        $response->assertSessionHas('success', 'Account created!');

        $this->assertDatabaseHas('users', [
            'email' => $email,
        ]);
    }

    public function test_creating_user_with_invalid_entries_returns_errors(): void
    {
        $this->actAsAdminUser();

        $response = $this->post(route('register'), [
            'name' => '',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'not-matching',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }
}
