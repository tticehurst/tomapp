<?php

namespace Tests\Feature;

use App\Ldap\LdapUser;
use App\Models\DomainController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LdapRecord\Models\Concerns\CanAuthenticate;
use LdapRecord\Query\Model\Builder;
use Tests\TestCase;

class LdapUserModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_object_classes_are_openldap_when_meta_key_set(): void
    {
        LdapUser::clearBootedModels();
        new LdapUser;
        $this->assertEquals(['inetOrgPerson'], LdapUser::$objectClasses);
    }

    public function test_object_classes_are_activedirectory_when_meta_key_set(): void
    {
        DomainController::query()->update(['directory_type' => 'activedirectory']);
        LdapUser::clearBootedModels();
        new LdapUser;
        $this->assertEquals(['top', 'person', 'organizationalPerson', 'user'], LdapUser::$objectClasses);
    }

    public function test_global_scope_is_applied_for_non_openldap(): void
    {
        DomainController::query()->update(['directory_type' => 'activedirectory']);
        LdapUser::clearBootedModels();
        new LdapUser;
        $scopes = (new LdapUser)->newQueryWithoutScopes()->getModel()->getGlobalScopes();
        $this->assertArrayHasKey('is_person', $scopes);
    }

    public function test_global_scope_is_not_applied_for_openldap(): void
    {
        LdapUser::clearBootedModels();
        new LdapUser;
        $scopes = (new LdapUser)->newQueryWithoutScopes()->getModel()->getGlobalScopes();
        $this->assertArrayNotHasKey('is_person', $scopes);
    }

    public function test_can_authenticate_trait_is_used(): void
    {
        $this->assertContains(
            CanAuthenticate::class,
            class_uses_recursive(LdapUser::class)
        );
    }

    public function test_global_scope_where_clause_is_applied(): void
    {
        DomainController::query()->update(['directory_type' => 'activedirectory']);

        LdapUser::clearBootedModels();

        $ldapUser = new LdapUser;
        $scopes = $ldapUser->newQueryWithoutScopes()->getModel()->getGlobalScopes();

        $mockQuery = $this->createMock(Builder::class);
        $mockQuery->expects($this->once())
            ->method('where')
            ->with('objectCategory', '=', 'person');

        ($scopes['is_person'])($mockQuery);
    }

    public function test_get_stable_identifier_returns_converted_guid_for_activedirectory(): void
    {
        DomainController::query()->update(['directory_type' => 'activedirectory']);
        LdapUser::clearBootedModels();
        $ldapUser = new LdapUser;
        $ldapUser->setAttribute('objectguid', 'some-guid-value');

        $this->assertEquals(
            $ldapUser->getConvertedGuid('some-guid-value'),
            $ldapUser->getStableIdentifier()
        );
    }
}
