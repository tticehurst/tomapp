<?php

namespace App\Services;

use App\Models\Log;
use App\Models\User;

class LoggerService
{
    public static function login(User $user): Log
    {
        return Log::create([
            "log_content" => "User logged in",
            "action" => "login",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function settingUpdate(string $settingName, string $settingValue, User $user): Log
    {
        return Log::create([
            "log_content" => "Setting updated: $settingName -> $settingValue",
            "action" => "setting_update",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function emailVerificationSent(User $user): Log
    {
        return Log::create([
            "log_content" => "Email verification link sent",
            "action" => "email_verification_sent",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function emailVerificationSuccess(User $user): Log
    {
        return Log::create([
            "log_content" => "Email verified successfully",
            "action" => "email_verification_success",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function register(User $user, User $action): Log
    {
        return Log::create([
            "log_content" => "User registered",
            "action" => "register",
            "actor_id" => $action->id,
            "ldap" => $action->ldap ?? false,
            "target_user_id" => $user->id
        ]);
    }

    public static function reportGenerate(User $user, string $report): Log
    {
        return Log::create([
            "log_content" => "User generated report: $report",
            "action" => "report_generate_success",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function reportGenerateFail(User $user, string $report): Log
    {
        return Log::create([
            "log_content" => "User failed to generate report: $report",
            "action" => "report_generate_fail",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function logout(User $user): Log
    {
        return Log::create([
            "log_content" => "User logged out",
            "action" => "logout",
            "actor_id" => $user->id,
            "ldap" => $user->ldap ?? false
        ]);
    }

    public static function failedLogin(string $usernameOrEmail, bool $ldap = false): Log
    {
        return Log::create([
            "log_content" => "Failed login attempt for: $usernameOrEmail",
            "action" => "failed_login",
            "actor_id" => null,
            "ldap" => $ldap
        ]);
    }

    public static function updatedProfile(User $updatedByUser, User $targetUser): Log
    {
        $isTargetLdap = $targetUser->ldap ? "LDAP" : "Local";

        return Log::create([
            "log_content" => "User updated profile",
            "action" => "update_profile",
            "actor_id" => $updatedByUser->id,
            "ldap" => $updatedByUser->ldap ?? false,
            "target_user_id" => $targetUser->id
        ]);
    }

    // public static function goToRoute(User $user, string $page): Log
    // {
    //     return Log::create([
    //         'log_content' => "User visited route: $page",
    //         'action' => 'visit_route',
    //         'actor_id' => $user->id,
    //         'ldap' => $user->ldap ?? false,
    //     ]);
    // }
}
