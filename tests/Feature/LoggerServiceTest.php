<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoggerService as Logger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoggerServiceTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_login_log_is_created_with_correct_fields(): void
    {
        $user = User::factory()->create(['ldap' => 1]);
        Logger::login($user);
        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => 'login',
            'ldap' => 1,
        ]);
    }

    public function test_logout_log_is_created_with_correct_fields(): void
    {
        $user = User::factory()->create(['ldap' => 1]);
        Logger::logout($user);
        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => 'logout',
            'ldap' => 1,
        ]);
    }

    public function test_failed_login_log_is_created_with_correct_fields(): void
    {
        $usernameOrEmail = fake()->unique()->safeEmail();
        Logger::failedLogin($usernameOrEmail);
        $this->assertDatabaseHas('logs', [
            'actor_id' => null,
            'action' => 'failed_login',
            'log_content' => "Failed login attempt for: $usernameOrEmail",
            'ldap' => 0,
        ]);
    }
}
