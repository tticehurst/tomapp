<?php

namespace App\Services;

use App\Models\Log;
use App\Models\Room;
use App\Models\User;

class LoggerService
{
    public static function login(User $user): Log
    {
        return Log::create([
            'log_content' => 'User logged in',
            'action' => 'login',
            'actor_id' => $user->id,
            'ldap' => $user->ldap ?? false,
        ]);
    }

    public static function register(User $user, User $action): Log
    {
        return Log::create([
            'log_content' => 'User registered',
            'action' => 'register',
            'actor_id' => $action->id,
            'ldap' => $action->ldap ?? false,
            'target_user_id' => $user->id,
        ]);
    }

    public static function reportGenerate(User $user, string $report): Log
    {

        return Log::create([
            'log_content' => "User generated report: $report",
            'action' => 'report_generate_success',
            'actor_id' => $user->id,
            'ldap' => $user->ldap ?? false,
        ]);
    }

    public static function reportGenerateFail(User $user, string $report): Log
    {

        return Log::create([
            'log_content' => "User failed to generate report: $report",
            'action' => 'report_generate_fail',
            'actor_id' => $user->id,
            'ldap' => $user->ldap ?? false,
        ]);
    }

    public static function logout(User $user): Log
    {
        return Log::create([
            'log_content' => 'User logged out',
            'action' => 'logout',
            'actor_id' => $user->id,
            'ldap' => $user->ldap ?? false,
        ]);
    }

    public static function failedLogin(string $usernameOrEmail, bool $ldap = false): Log
    {
        return Log::create([
            'log_content' => "Failed login attempt for: $usernameOrEmail",
            'action' => 'failed_login',
            'actor_id' => null,
            'ldap' => $ldap,
        ]);
    }

    /** Something sent through Foghorn: an alert, a lock or an unlock. No room means every computer. */
    public static function foghorn(User $user, ?Room $room, string $action, string $content): Log
    {
        return Log::create([
            'log_content' => $content,
            'action' => $action,
            'actor_id' => $user->id,
            'ldap' => $user->ldap ?? false,
            'target_room_id' => $room?->id,
        ]);
    }

    /** About to ask Foghorn to do something. Logged as "{action}_attempt". */
    public static function foghornAttempt(User $user, ?Room $room, string $action, string $content): Log
    {
        return self::foghorn($user, $room, "{$action}_attempt", $content);
    }

    /** Foghorn (or tomapp, before asking it) could not do it. Logged as "{action}_fail". */
    public static function foghornFail(User $user, ?Room $room, string $action, string $content): Log
    {
        return self::foghorn($user, $room, "{$action}_fail", $content);
    }

    public static function updatedProfile(User $updatedByUser, User $targetUser): Log
    {
        $isTargetLdap = $targetUser->ldap ? 'LDAP' : 'Local';

        return Log::create([
            'log_content' => 'User updated profile',
            'action' => 'update_profile',
            'actor_id' => $updatedByUser->id,
            'ldap' => $updatedByUser->ldap ?? false,
            'target_user_id' => $targetUser->id,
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
