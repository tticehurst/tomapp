<?php

namespace App\Services;

use App\Models\Log;
use App\Models\User;

class Logger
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

    public static function updatedProfile(User $updatedByUser, User $targetUser): Log
    {
        $isTargetLdap = $targetUser->ldap ? 'LDAP' : 'Local';

        return Log::create([
            'log_content' => "User updated profile: {$targetUser->name} ({$targetUser->email}) [{$isTargetLdap}]",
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
