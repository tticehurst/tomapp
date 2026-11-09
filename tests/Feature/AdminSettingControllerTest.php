<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use App\Services\LdapConnectionService;
use App\Services\NewLdapConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use Tests\TestCase;

class AdminSettingControllerTest extends TestCase
{
    use RefreshDatabase;

    private function actAsAdminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        return $user;
    }

    public function test_updating_settings_with_valid_entries_returns_success(): void
    {
        $this->actAsAdminUser();

        $response = $this->patch(route('admin.settings.update'), [
            'settings' => [
                'rooms_ou' => 'abcd',
                'default_theme' => 'light',
            ],
        ]);

        $response->assertRedirect(route('admin'));
        $response->assertSessionHas('success');
    }

    public function test_updating_settings_with_invalid_entries_returns_validation_errors(): void
    {
        $this->actAsAdminUser();

        $response = $this->patch(route('admin.settings.update'), [
            'settings' => [
                'rooms_ou' => 1234,
                'default_theme' => 'invalid_theme',
            ],
        ]);

        $response->assertSessionHasErrors();
    }

    public function test_updating_ldap_settings_persists_connection_values_and_a_new_password(): void
    {
        $this->actAsAdminUser();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertRedirect(route('admin'));
        $response->assertSessionHas('success', 'LDAP settings updated.');

        $domainController = DomainController::firstOrFail();
        $this->assertSame('127.0.0.1', $domainController->ip_address);
        $this->assertSame(1636, $domainController->port);
        $this->assertTrue($domainController->use_tls);
        $this->assertFalse($domainController->use_starttls);
        $this->assertTrue($domainController->skip_certificate_verification);
        $this->assertSame('openldap', $domainController->directory_type);
        $this->assertSame('Passw0rd', $domainController->password);
    }

    public function test_updating_ldap_settings_without_a_password_keeps_the_existing_password(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingPassword = $domainController->password;

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => 1636,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertRedirect(route('admin'));
        $this->assertSame($existingPassword, DomainController::firstOrFail()->password);
    }

    public function test_invalid_ldap_credentials_are_rejected_before_persistence(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingAddress = $domainController->ip_address;

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'invalid-password',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'ldap_password' => 'LDAP bind failed. Check the username and password.',
        ]);

        $this->assertSame($existingAddress, DomainController::firstOrFail()->ip_address);
    }

    public function test_ldaps_and_starttls_cannot_both_be_enabled(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
            'use_tls' => true,
            'use_starttls' => true,
        ]);

        $response->assertSessionHasErrors([
            'use_tls' => 'Choose either LDAPS or StartTLS, not both.',
        ]);
    }

    public function test_a_transport_must_be_selected(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
        ]);

        $response->assertSessionHasErrors([
            'use_tls' => 'Select either LDAPS or StartTLS.',
        ]);
    }

    public function test_changing_domains_deletes_unmatched_ldap_users(): void
    {
        $this->actAsAdminUser();

        $oldUser = User::factory()->create([
            'email' => 'old@example.com',
            'ldap' => true,
            'ldap_identifier' => 'old-entry-id',
        ]);

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=other,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertRedirect(route('admin'));
        $this->assertDatabaseMissing('users', ['id' => $oldUser->id]);
    }

    public function test_bind_exception_returns_an_exception(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingUsername = $domainController->username;

        // A bind DN that does not exist on the real server makes the bind fail.
        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => $domainController->domain_name,
            'username' => 'cn=nobody,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'ldap_password' => 'LDAP bind failed. Check the username and password.',
        ]);

        $this->assertSame($existingUsername, DomainController::firstOrFail()->username);
    }

    public function test_connection_exception_returns_an_exception(): void
    {
        $this->actAsAdminUser();

        // The real server can't be made to raise a ConnectionException on demand
        // (an unreachable host surfaces as a BindException), so this one uses a
        // hand-written fake service instead of a Mockery mock.
        $this->app->instance(LdapConnectionService::class, new class extends LdapConnectionService
        {
            public function fromConfiguration(array $configuration): Connection
            {
                throw new ConnectionException('Connection failed');
            }
        });

        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1389,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'ip_address' => 'Could not connect to the LDAP server. Check the address, port, and TLS settings.',
        ]);
    }

    public function test_ldap_record_exception_returns_an_exception(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingDomain = $domainController->domain_name;

        // Binding works, but searching under a base DN that isn't a valid DN makes
        // the real server reject the search, which LdapRecord raises as an
        // LdapRecordException. Changing the domain is what triggers that search.
        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'this-is-not-a-valid-dn',
            'username' => $domainController->username,
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'domain_name' => 'Could not read users from the LDAP directory. Check the domain and directory type.',
        ]);

        $this->assertSame($existingDomain, DomainController::firstOrFail()->domain_name);
    }

    public function test_unexpected_exception_returns_an_exception(): void
    {
        $this->actAsAdminUser();

        // Connects to the real server, then fails the way an unexpected, non-LDAP
        // error would. Everything except detectDirectoryType() is the real service.
        $this->app->instance(LdapConnectionService::class, new class extends LdapConnectionService
        {
            public function detectDirectoryType(Connection $connection): string
            {
                throw new \RuntimeException('Unexpected error');
            }
        });

        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'domain_name' => 'Could not verify the LDAP directory type.',
        ]);
    }

    public function test_changing_to_new_domain_deletes_old_users(): void
    {
        $this->actAsAdminUser();

        // Ask the real server for the entryUUIDs of its users so the "kept" user
        // matches an identifier that genuinely exists in the new domain.
        $directory = NewLdapConnection::getUserIdentifiers(
            NewLdapConnection::connect(),
            'openldap'
        );
        $this->assertNotEmpty($directory['identifiers']);
        $realIdentifier = $directory['identifiers'][0];

        User::factory()->create([
            'ldap' => true,
            'ldap_identifier' => $realIdentifier,
        ]);

        User::factory()->create([
            'ldap' => true,
            'ldap_identifier' => 'old-entry-id',
        ]);

        User::factory()->create([
            'ldap' => false,
            'ldap_identifier' => 3,
            'email' => 'local.user@example.test',
        ]);

        $domainController = DomainController::firstOrFail();

        $originalPassword = $domainController->getRawOriginal('password');

        // A different base DN from the current one, but it still contains the users.
        $newDomain = 'ou=users,dc=test,dc=local';

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => $newDomain,
            'username' => $domainController->username,
            // No password: the stored one must be reused for the bind to succeed.
            'ldap_password' => null,
            'use_tls' => true,
            'use_starttls' => false,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertRedirect(route('admin'));

        $response->assertSessionHas('success', 'LDAP settings updated.');

        $this->assertDatabaseHas('users', [
            'ldap_identifier' => $realIdentifier,
        ]);

        $this->assertDatabaseMissing('users', [
            'ldap_identifier' => 'old-entry-id',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'local.user@example.test',
        ]);

        $this->assertDatabaseHas('domain_controllers', [
            'id' => $domainController->id,
            'domain_name' => $newDomain,
            'directory_type' => 'openldap',
            'use_tls' => true,
            'use_starttls' => false,
        ]);

        $this->assertSame(
            $originalPassword,
            $domainController->fresh()->getRawOriginal('password')
        );
    }

    public function test_changing_domain_deletes_ldap_users_whose_email_is_missing_from_new_directory(): void
    {
        $this->actAsAdminUser();

        // testuser@test.local is a real user in the LDIF fixtures.
        User::factory()->create([
            'ldap' => true,
            'ldap_identifier' => null,
            'email' => 'testuser@test.local',
        ]);

        User::factory()->create([
            'ldap' => true,
            'ldap_identifier' => null,
            'email' => 'delete.me@example.test',
        ]);

        User::factory()->create([
            'ldap' => false,
            'ldap_identifier' => null,
            'email' => 'local.user@example.test',
        ]);

        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'ou=users,dc=test,dc=local',
            'username' => $domainController->username,
            'ldap_password' => null,
            'use_tls' => true,
            'use_starttls' => false,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertRedirect(route('admin'));

        $this->assertDatabaseHas('users', [
            'email' => 'testuser@test.local',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'delete.me@example.test',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'local.user@example.test',
        ]);
    }
}
