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

    protected function signInWithAccessLevelAdmin(): User
    {
        $user = User::factory()->create([
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);

        if ($user instanceof User) {
            $user->accessLevel->access_admin = 1;
            $user->accessLevel->save();
            $this->actingAs($user);
        }

        return $user;
    }

    protected function signInWithAccessLevelInventory(): User
    {
        $user = User::factory()->create([
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);

        if ($user instanceof User) {
            $user->accessLevel->access_inventory = 1;
            $user->accessLevel->save();
            $this->actingAs($user);
        }

        return $user;
    }

    protected function signInWithAccessLevelTickets(): User
    {
        $user = User::factory()->create([
            'email' => 'first.last@example.com',
            'password' => bcrypt('password'),
        ]);

        if ($user instanceof User) {
            $user->accessLevel->access_tickets = 1;
            $user->accessLevel->save();
            $this->actingAs($user);
        }

        return $user;
    }

    // actual tests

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

    // public function test_unauthenticated_user_can_get_register_page(): void
    // {
    //     $response = $this->get('/register');
    //     $response->assertStatus(200);
    // }

    public function test_unauthenticated_user_cannot_get_inventory_page(): void
    {
        $response = $this->get('/inventory');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('login');
    }

    public function test_unauthenticated_user_cannot_get_admin_page(): void
    {
        $response = $this->get('/admin');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('login');
    }

    public function test_unauthenticated_user_cannot_get_tickets_page(): void
    {
        $response = $this->get('/tickets');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('login');
    }

    public function test_unauthenticated_user_cannot_get_profile_page(): void
    {
        $response = $this->get('/profile');
        $response->assertStatus(302);
        $response->assertRedirectToRoute('login');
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

    // Admin tests
    public function test_authenticated_user_with_access_level_admin_get_admin_page(): void
    {
        $this->signInWithAccessLevelAdmin();

        $response = $this->get('/admin');
        $response->assertStatus(200);
    }

    public function test_authenticated_user_with_access_level_admin_get_inventory_page(): void
    {
        $this->signInWithAccessLevelAdmin();

        $response = $this->get('/inventory');
        $response->assertStatus(403);
    }

    public function test_authenticated_user_with_access_level_admin_get_tickets_page(): void
    {
        $this->signInWithAccessLevelAdmin();

        $response = $this->get('/tickets');
        $response->assertStatus(403);
    }

    // Inventory tests
    public function test_authenticated_user_with_access_level_inventory_get_inventory_page(): void
    {
        $this->signInWithAccessLevelInventory();

        $response = $this->get('/inventory');
        $response->assertStatus(200);
    }

    public function test_authenticated_user_with_access_level_inventory_get_admin_page(): void
    {
        $this->signInWithAccessLevelInventory();

        $response = $this->get('/admin');
        $response->assertStatus(403);
    }

    public function test_authenticated_user_with_access_level_inventory_get_tickets_page(): void
    {
        $this->signInWithAccessLevelInventory();

        $response = $this->get('/tickets');
        $response->assertStatus(403);
    }

    // Ticket tests
    public function test_authenticated_user_with_access_level_tickets_get_tickets_page(): void
    {
        $this->signInWithAccessLevelTickets();

        $response = $this->get('/tickets');
        $response->assertStatus(200);
    }

    public function test_authenticated_user_with_access_level_tickets_get_admin_page(): void
    {
        $this->signInWithAccessLevelTickets();

        $response = $this->get('/admin');
        $response->assertStatus(403);
    }

    public function test_authenticated_user_with_access_level_tickets_get_inventory_page(): void
    {
        $this->signInWithAccessLevelTickets();

        $response = $this->get('/inventory');
        $response->assertStatus(403);
    }
}
