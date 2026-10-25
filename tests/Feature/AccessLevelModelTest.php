<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessLevelModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_new_user_has_no_roles_or_permissions(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->roles->isEmpty());
        $this->assertTrue($user->permissions->isEmpty());
    }
}
