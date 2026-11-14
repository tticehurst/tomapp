<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_ldap_user_cannot_become_local_by_spoofing_the_ldap_field(): void
    {
        $ldapUser = User::factory()->create([
            'ldap' => true,
            'email' => 'ldap.user@example.com',
            'password' => null,
        ]);

        $response = $this->actingAs($ldapUser)->patch(route('profile.update', $ldapUser), [
            'ldap' => '0',
            'name' => 'Hacker',
            'email' => 'attacker@example.com',
            'profile_icon' => 'https://avatars.laravel.cloud/testing',
            'password' => 'hacked-password',
        ]);

        $response->assertRedirectBackWithoutErrors();

        $ldapUser->refresh();
        $this->assertSame('ldap.user@example.com', $ldapUser->email);
        $this->assertNotSame('Hacker', $ldapUser->name);
        $this->assertNull($ldapUser->password);
    }

    public function test_profile_icon_must_be_http_or_https(): void
    {
        $user = User::factory()->create(['ldap' => false]);

        $this->actingAs($user)->patch(route('profile.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'profile_icon' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('profile_icon');
    }

    public function test_access_admin_permission_alone_cannot_assign_roles(): void
    {
        $delegate = User::factory()->create(['ldap' => false]);
        $delegate->givePermissionTo('access admin');
        $target = User::factory()->create(['ldap' => false]);

        $this->actingAs($delegate)
            ->patch(route('admin.user.roles', $target), ['roles' => []])
            ->assertForbidden();
    }

    public function test_local_login_is_rate_limited(): void
    {
        $user = User::factory()->create(['ldap' => false]);
        RateLimiter::clear('login');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'auth_type' => 'local',
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'auth_type' => 'local',
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
