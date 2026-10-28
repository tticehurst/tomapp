<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LdapRecord\Auth\BindException;
use LdapRecord\Container;
use LdapRecord\Laravel\Auth\NoDatabaseUserProvider;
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

    // LDAP login tests

    public function test_successful_ldap_login(): void
    {

        $this->assertTrue(Container::getDefaultConnection()->isConnected(), 'LDAP connection should be established');

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'Passw0rd',
            'auth_type' => 'ldap',
        ]);

        $response->assertRedirectToRoute('welcome');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'name' => 'testuser',
            'email' => 'testuser@test.local',
            'ldap' => true,
        ]);
    }

    public function test_failed_ldap_login_incorrect_credentials(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), 'LDAP connection should be established');

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'WrongPassword',
            'auth_type' => 'ldap',
        ]);

        $response->assertSessionHasErrors(['username' => 'These credentials do not match our records.']);
    }

    public function test_failed_ldap_login_correct_credentials_no_email(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), 'LDAP connection should be established');

        $response = $this->post('/login', [
            'username' => 'testuser_no_email',
            'password' => 'Passw0rd',
            'auth_type' => 'ldap',
        ]);

        $response->assertSessionHasErrors(['username' => 'Your LDAP account does not have an email address configured.']);
    }

    public function test_ldap_login_when_local_user_with_email_exists(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), 'LDAP connection should be established');

        User::factory()->create([
            'email' => 'testuser@test.local',
        ]);

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'Passw0rd',
            'auth_type' => 'ldap',
        ]);

        $response->assertSessionHasErrors(['username' => 'An account with this email already exists. Please use local authentication.']);
    }

    public function test_ldap_login_with_bind_exception(): void
    {
        $mockProvider = $this->createMock(NoDatabaseUserProvider::class);
        $mockProvider->method('retrieveByCredentials')
            ->willThrowException(new BindException);

        $this->app['auth']->provider('ldap', fn () => $mockProvider);

        $response = $this->post('/login', [
            'username' => 'testuser',
            'password' => 'Passw0rd',
            'auth_type' => 'ldap',
        ]);

        $response->assertSessionHasErrors([
            'username' => 'LDAP authentication failed. Please check your bind.',
        ]);
    }

    public function test_local_login_when_local_auth_disabled_is_denied(): void
    {
        Setting::set('local_auth_enabled', false);

        $localUser = User::factory()->create([
            'password' => bcrypt('password'),
        ]);

        $response = $this->post('/login', [
            'email' => $localUser->email,
            'password' => 'password',
            'auth_type' => 'local',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors();
        $this->assertEquals(
            'Local authentication is currently disabled.',
            session('errors')->first()
        );
    }
}
