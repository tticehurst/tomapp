<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoggerService as Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoggerServiceTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    /** @return array<string, array{string, string}> */
    public static function userActionProvider(): array
    {
        return [
            'login' => ['login', 'login'],
            'logout' => ['logout', 'logout'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function reportActionProvider(): array
    {
        return [
            'report_generate_success' => ['reportGenerate', 'report_generate_success'],
            'report_generate_fail' => ['reportGenerateFail', 'report_generate_fail'],
        ];
    }

    #[DataProvider('userActionProvider')]
    public function test_user_action_log_is_created_with_correct_fields(string $method, string $action): void
    {
        $user = User::factory()->create(['ldap' => 1]);
        Logger::$method($user);
        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => $action,
            'ldap' => 1,
        ]);
    }

    #[DataProvider('reportActionProvider')]
    public function test_report_action_log_is_created_with_correct_fields(string $method, string $action): void
    {
        $user = User::factory()->create(['ldap' => 0]);
        Logger::$method($user, fake()->word());
        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => $action,
            'ldap' => 0,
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
