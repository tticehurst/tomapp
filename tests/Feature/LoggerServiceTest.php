<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\LoggerService as Logger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoggerServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @return iterable<string, array{string, string, string, bool}> */
    public static function userActionProvider(): iterable
    {
        $actions = [
            "login" => ["login", "login", "User logged in"],
            "logout" => ["logout", "logout", "User logged out"],
            "email_verification_sent" => [
                "emailVerificationSent",
                "email_verification_sent",
                "Email verification link sent"
            ],
            "email_verification_success" => [
                "emailVerificationSuccess",
                "email_verification_success",
                "Email verified successfully"
            ]
        ];

        foreach ($actions as $name => [$method, $action, $content]) {
            yield "$name (local)" => [$method, $action, $content, false];
            yield "$name (ldap)" => [$method, $action, $content, true];
        }
    }

    /** @return iterable<string, array{string, string, string, bool}> */
    public static function reportActionProvider(): iterable
    {
        $actions = [
            "report_generate_success" => ["reportGenerate", "report_generate_success", "User generated report: "],
            "report_generate_fail" => ["reportGenerateFail", "report_generate_fail", "User failed to generate report: "]
        ];

        foreach ($actions as $name => [$method, $action, $prefix]) {
            yield "$name (local)" => [$method, $action, $prefix, false];
            yield "$name (ldap)" => [$method, $action, $prefix, true];
        }
    }

    /** @return array<string, array{bool}> */
    public static function userTypeProvider(): array
    {
        return [
            "local" => [false],
            "ldap" => [true]
        ];
    }

    /** @return array<string, array{bool, bool}> */
    public static function actorTargetProvider(): array
    {
        return [
            "local actor, local target" => [false, false],
            "local actor, ldap target" => [false, true],
            "ldap actor, local target" => [true, false],
            "ldap actor, ldap target" => [true, true]
        ];
    }

    #[DataProvider("userActionProvider")]
    public function test_user_action_log_is_created_with_correct_fields(
        string $method,
        string $action,
        string $content,
        bool $ldap
    ): void {
        $user = User::factory()->create(["ldap" => $ldap]);

        $log = Logger::$method($user);

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => $user->id,
            "action" => $action,
            "log_content" => $content,
            "ldap" => $ldap,
            "target_user_id" => null
        ]);
    }

    #[DataProvider("reportActionProvider")]
    public function test_report_action_log_is_created_with_correct_fields(
        string $method,
        string $action,
        string $prefix,
        bool $ldap
    ): void {
        $user = User::factory()->create(["ldap" => $ldap]);
        $report = fake()->word();

        $log = Logger::$method($user, $report);

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => $user->id,
            "action" => $action,
            "log_content" => $prefix . $report,
            "ldap" => $ldap
        ]);
    }

    #[DataProvider("userTypeProvider")]
    public function test_setting_update_log_is_created_with_correct_fields(bool $ldap): void
    {
        $user = User::factory()->create(["ldap" => $ldap]);
        $name = fake()->word();
        $value = fake()->word();

        $log = Logger::settingUpdate($name, $value, $user);

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => $user->id,
            "action" => "setting_update",
            "log_content" => "Setting updated: $name -> $value",
            "ldap" => $ldap
        ]);
    }

    #[DataProvider("actorTargetProvider")]
    public function test_register_log_is_created_with_correct_fields(bool $actorLdap, bool $targetLdap): void
    {
        $actor = User::factory()->create(["ldap" => $actorLdap]);
        $target = User::factory()->create(["ldap" => $targetLdap]);

        // Note the argument order: new user first, then whoever performed the action
        $log = Logger::register($target, $actor);

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => $actor->id,
            "target_user_id" => $target->id,
            "action" => "register",
            "log_content" => "User registered",
            "ldap" => $actorLdap
        ]);
    }

    #[DataProvider("actorTargetProvider")]
    public function test_updated_profile_log_is_created_with_correct_fields(bool $actorLdap, bool $targetLdap): void
    {
        $actor = User::factory()->create(["ldap" => $actorLdap]);
        $target = User::factory()->create(["ldap" => $targetLdap]);

        $log = Logger::updatedProfile($actor, $target);

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => $actor->id,
            "target_user_id" => $target->id,
            "action" => "update_profile",
            "log_content" => "User updated profile",
            "ldap" => $actorLdap
        ]);
    }

    #[DataProvider("userTypeProvider")]
    public function test_failed_login_log_is_created_with_correct_fields(bool $ldap): void
    {
        $usernameOrEmail = $ldap ? fake()->userName() : fake()->safeEmail();

        $log = Logger::failedLogin($usernameOrEmail, $ldap);

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "actor_id" => null,
            "action" => "failed_login",
            "log_content" => "Failed login attempt for: $usernameOrEmail",
            "ldap" => $ldap
        ]);
    }

    public function test_failed_login_defaults_to_local(): void
    {
        $log = Logger::failedLogin(fake()->safeEmail());

        $this->assertDatabaseHas("logs", [
            "id" => $log->id,
            "ldap" => false
        ]);
    }
}
