<?php

namespace Tests\Feature;

use App\Ldap\LdapUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_get_login_page(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_post_login_page_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'auth_type' => 'local',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertArrayHasKey('success', session()->all());
        $response->assertRedirect('/');
    }

    public function test_post_login_page_incorrect_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'auth_type' => 'local',
        ]);

        $response->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_post_login_no_password_provided(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => '',
            'auth_type' => 'local',

        ]);

        $response->assertSessionHasErrors(['password']);
    }

    public function test_post_login_no_email_provided(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => '',
            'password' => $user->password,
            'auth_type' => 'local',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirectToRoute('welcome');
        $response->assertSessionHas('success', 'You have been logged out!');
    }

    public function test_login_with_no_auth_type(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $user->password,
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['auth_type' => 'The auth type field is required.']);
    }

    public function test_login_with_invalid_auth_type(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => $user->password,
            'auth_type' => 'invalid',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['auth_type' => 'The selected auth type is invalid.']);
    }

    // LDAP

    public function test_navbar_shows_ldap_badge_for_ldap_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'ldap' => true,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertSee('LDAP');
    }

    public function test_navbar_does_not_show_ldap_badge_for_local_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            'ldap' => false,
        ]);

        $response = $this->actingAs($user)->get('/');

        $response->assertOk();
        $response->assertDontSee('LDAP');
    }

    // LDAP Login Tests

    // public function test_ldap_login_success(): void
    // {
    //     $ldapUser = LdapUser::create([
    //         'samaccountname' => ['john.doe'],
    //         'mail' => ['john@example.com'],
    //         'cn' => ['John Doe'],
    //     ]);

    //     $this->actingAs($ldapUser);
    //     // $response = $this->post('/login', [
    //     //     'username' => 'john.doe',
    //     //     'password' => 'secret',
    //     //     'auth_type' => 'ldap',
    //     // ]);
    //     $this->get('/');
    //     // $response->assertSessionHas('success');
    //     $this->assertAuthenticatedAs($ldapUser);
    //     $this->assertDatabaseHas('users', [
    //         'email' => 'john@example.com',
    //         'name' => 'John Doe',
    //         'ldap' => true,
    //     ]);
    // }
}
