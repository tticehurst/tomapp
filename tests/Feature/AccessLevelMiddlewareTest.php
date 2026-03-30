<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessLevelMiddlewareTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    protected function signInNoAccessLevels(): User
    {
        $user = User::factory()->create([
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        return $user;
    }

    public function test_unauthenticated_user_can_get_homepage(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_can_get_login_page(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_can_get_register_page(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_get_inventory_page(): void
    {
        $response = $this->get('/inventory');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_cannot_get_admin_page(): void
    {
        $response = $this->get('/admin');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_cannot_get_tickets_page(): void
    {
        $response = $this->get('/tickets');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_unauthenticated_user_cannot_get_profile_page(): void
    {
        $response = $this->get('/profile');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_without_access_level_cannot_get_inventory_page(): void
    {
        $this->signInNoAccessLevels();

        $response = $this->get('/inventory');
        $response->assertStatus(403);
    }

    public function test_authenticated_user_without_access_level_cannot_get_admin_page(): void
    {
        $this->signInNoAccessLevels();

        $response = $this->get('/admin');
        $response->assertStatus(403);
    }

    public function test_authenticated_user_without_access_level_cannot_get_tickets_page(): void
    {
        $this->signInNoAccessLevels();

        $response = $this->get('/tickets');
        $response->assertStatus(403);
    }

    public function test_authenticated_user_without_access_level_can_get_profile_page(): void
    {
        $this->signInNoAccessLevels();

        $response = $this->get('/profile');
        $response->assertStatus(200);
    }

    // TODO - finish with all the access levels
}
