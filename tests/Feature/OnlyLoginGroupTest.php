<?php

namespace Tests\Feature;

use App\Ldap\LdapUser;
use App\Ldap\Rules\OnlyLoginGroup;
use App\Models\DomainController;
use App\Models\Setting;
use Tests\TestCase;

class OnlyLoginGroupTest extends TestCase
{
    public function test_when_login_group_is_blank_then_access_is_denied(): void
    {
        Setting::set("login_group", "");

        $this->expectExceptionMessageIsOrContains("Login group is not configured");

        new OnlyLoginGroup()->passes(new LdapUser());
    }

    public function test_when_login_group_does_not_exist_then_access_is_denied(): void
    {
        Setting::set("login_group", "missing group");

        $this->expectExceptionMessageIsOrContains('Group "missing group" does not exist in the directory.');

        new OnlyLoginGroup()->passes(new LdapUser());
    }

    public function test_when_user_is_not_a_member_then_access_is_denied(): void
    {
        Setting::set("login_group", "tomapp users");
        $user = LdapUser::query()->where("uid", "unknown")->first() ?? new LdapUser();
        $user->setDn("cn=unknown,ou=users,dc=test,dc=local");

        $this->expectExceptionMessageIsOrContains("Your account is not a member of the tomapp users group.");

        new OnlyLoginGroup()->passes($user);
    }

    public function test_when_user_is_a_member_then_access_is_allowed(): void
    {
        Setting::set("login_group", "tomapp users");
        $user = LdapUser::query()->where("uid", "testuser")->firstOrFail();

        $this->assertTrue(new OnlyLoginGroup()->passes($user));
    }

    public function test_active_directory_membership_filter_is_used(): void
    {
        Setting::set("login_group", "tomapp users");
        $user = LdapUser::query()->where("uid", "not in login group")->firstOrFail();
        DomainController::query()->update(["directory_type" => "activedirectory"]);

        $this->expectExceptionMessageIsOrContains("Your account is not a member of the tomapp users group.");

        new OnlyLoginGroup()->passes($user);
    }

    public function test_openldap_membership_filter_is_used(): void
    {
        DomainController::query()->update(["directory_type" => "openldap"]);
        Setting::set("login_group", "tomapp users");
        $user = LdapUser::query()->where("uid", "not in login group")->firstOrFail();

        $this->expectExceptionMessageIsOrContains("Your account is not a member of the tomapp users group.");

        new OnlyLoginGroup()->passes($user);
    }
}
