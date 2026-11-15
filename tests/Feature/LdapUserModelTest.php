<?php

namespace Tests\Feature;

use App\Ldap\LdapUser;
use App\Models\DomainController;
use LdapRecord\Models\Concerns\CanAuthenticate;
use LdapRecord\Query\Model\Builder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LdapUserModelTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    /** @return array<string, array{string, list<string>}> */
    public static function objectClassesProvider(): array
    {
        return [
            'openldap' => ['openldap', ['inetOrgPerson']],
            'activedirectory' => ['activedirectory', ['top', 'person', 'organizationalPerson', 'user']],
        ];
    }

    /** @return array<string, array{string, bool}> */
    public static function globalScopeProvider(): array
    {
        return [
            'openldap has no scope' => ['openldap', false],
            'activedirectory has the scope' => ['activedirectory', true],
        ];
    }

    /** @param list<string> $expectedClasses */
    #[DataProvider('objectClassesProvider')]
    public function test_object_classes_match_directory_type(string $directoryType, array $expectedClasses): void
    {
        DomainController::query()->update(['directory_type' => $directoryType]);
        LdapUser::clearBootedModels();
        new LdapUser;

        $this->assertEquals($expectedClasses, LdapUser::$objectClasses);
    }

    #[DataProvider('globalScopeProvider')]
    public function test_global_scope_is_only_applied_for_non_openldap(string $directoryType, bool $expectScope): void
    {
        DomainController::query()->update(['directory_type' => $directoryType]);
        LdapUser::clearBootedModels();
        new LdapUser;

        $scopes = (new LdapUser)->newQueryWithoutScopes()->getModel()->getGlobalScopes();

        if ($expectScope) {
            $this->assertArrayHasKey('is_person', $scopes);
        } else {
            $this->assertArrayNotHasKey('is_person', $scopes);
        }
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
