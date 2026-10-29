<?php

namespace App\Ldap\Rules;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use LdapRecord\Laravel\Auth\Rule;
use LdapRecord\Models\ActiveDirectory\Group;
use LdapRecord\Models\Model as LdapModel;

class OnlyLoginGroup implements Rule
{
    public function passes(LdapModel $user, ?Eloquent $model = null): bool
    {
        $name = trim((string) Setting::get('login_group'));

        if ($name === '') {
            $this->deny('Login is not configured. Please contact IT.');
        }

        $groupDn = $this->resolveGroupDn($name);

        if ($groupDn === null) {
            $this->deny('Login is not configured. Please contact IT.');
        }

        $isMember = Group::query()
            ->setDn($groupDn)
            ->rawFilter('(member:1.2.840.113556.1.4.1941:='.ldap_escape($user->getDn(), '', LDAP_ESCAPE_FILTER).')')
            ->read()
            ->exists();

        if (! $isMember) {
            $this->deny("Your account is not a member of the {$name} group.");
        }

        return true;
    }

    private function deny(string $message): never
    {
        throw ValidationException::withMessages([
            'username' => $message, // must match your login form's field name
        ]);
    }

    private function resolveGroupDn(string $name): ?string
    {
        $key = 'ldap.login_group_dn.'.sha1(strtolower($name));

        $cached = Cache::get($key);

        if (is_string($cached)) {
            return $cached;
        }
        $groups = Group::query()
            ->where('samaccountname', '=', $name)
            ->get();

        if ($groups->count() !== 1) {
            return null;
        }

        $dn = $groups->first()->getDn();

        // Only cache successes, so a typo or a group created later is picked up immediately.
        Cache::put($key, $dn, now()->addMinutes(10));

        return $dn;
    }
}
