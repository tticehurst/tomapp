<?php

namespace Tests\Feature;

use App\Models\Room;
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

    /** @return array<string, array{string, string}> */
    public static function foghornStageProvider(): array
    {
        return [
            'attempt' => ['foghornAttempt', 'foghorn_alert_attempt'],
            'fail' => ['foghornFail', 'foghorn_alert_fail'],
            'success' => ['foghorn', 'foghorn_alert'],
        ];
    }

    #[DataProvider('foghornStageProvider')]
    public function test_foghorn_log_is_created_with_correct_fields(string $method, string $action): void
    {
        $user = User::factory()->create(['ldap' => 1]);
        $room = Room::create(['room_name' => 'Lab 1', 'room_dn' => 'ou=lab1,dc=test,dc=local', 'room_active' => true]);

        Logger::$method($user, $room, 'foghorn_alert', 'Sent Foghorn alert "Hi" to Lab 1');
        Logger::$method($user, null, 'foghorn_alert', 'Sent Foghorn alert "Hi" to every computer');

        $this->assertDatabaseHas('logs', [
            'actor_id' => $user->id,
            'action' => $action,
            'target_room_id' => $room->id,
            'log_content' => 'Sent Foghorn alert "Hi" to Lab 1',
            'ldap' => 1,
        ]);
        $this->assertDatabaseHas('logs', ['action' => $action, 'target_room_id' => null]);
    }
}
