<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureLdapMiddlewareTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_patching_ldap_route_with_non_ldap_user(): void
    {
        $user = User::factory()->create([
            'ldap' => false,
        ]);
        $user->assignRole('admin');

        $response = $this->actingAs($user)->patch("/admin/user/{$user->id}/rooms");

        $response->assertStatus(403);
    }

    public function test_patching_ldap_route_with_ldap_user(): void
    {
        $user = User::factory()->create([
            'ldap' => true,
        ]);
        $user->assignRole('admin');

        $response = $this->actingAs($user)->patch("/admin/user/{$user->id}/rooms");

        $response->assertStatus(302);
    }
}
