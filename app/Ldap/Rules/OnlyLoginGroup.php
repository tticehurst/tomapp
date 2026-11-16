<?php

namespace App\Ldap\Rules;

use App\Models\DomainController;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Validation\ValidationException;
use LdapRecord\Laravel\Auth\Rule;
use LdapRecord\Models\Entry;
use LdapRecord\Models\Model as LdapModel;

class OnlyLoginGroup implements Rule
{
    public function passes(LdapModel $user, ?Eloquent $model = null): bool
    {
        $name = trim((string) Setting::get('login_group'));

        if ($name === '') {
            $this->deny('Login group is not configured');
        }

        $groupDn = $this->resolveGroupDn($name);

        if ($groupDn === null) {
            $this->deny("Group \"$name\" does not exist in the directory.");
        }

        if (! $this->isMember($user, $groupDn)) {
            $this->deny("Your account is not a member of the {$name} group.");
        }

        return true;
    }

    private function resolveGroupDn(string $name): ?string
    {
        $n = ldap_escape($name, '', LDAP_ESCAPE_FILTER);

        $filter = "(&(|(objectClass=group)(objectClass=groupOfNames)(objectClass=groupOfUniqueNames))(|(cn=$n)(sAMAccountName=$n)))";

        return Entry::query()->rawFilter($filter)->first()?->getDn();
    }

    private function isMember(LdapModel $user, string $groupDn): bool
    {
        $dn = ldap_escape($user->getDn(), '', LDAP_ESCAPE_FILTER);

        $filter = $this->isActiveDirectory()
        // matches in chain , aka looks under every child group to see if the user is a child anywhere
        // idk why they chose random numbers
            ? "(member:1.2.840.113556.1.4.1941:=$dn)"
            : "(|(member=$dn)(uniqueMember=$dn))";

        return Entry::query()
            ->setDn($groupDn)
            ->rawFilter($filter)
            ->read()
            ->exists();
    }

    private function isActiveDirectory(): bool
    {
        return strtolower(trim((string) DomainController::query()->value('directory_type'))) === 'activedirectory';
    }

    private function deny(string $message): never
    {
        throw ValidationException::withMessages([
            'username' => $message,
        ]);
    }
}
