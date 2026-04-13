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
}
