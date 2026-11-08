<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use App\Services\LdapConnectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LdapRecord\Auth\BindException;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use Mockery;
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

        $ldap = Mockery::mock(LdapConnectionService::class);

        $ldap->shouldReceive('fromConfiguration')
            ->once()
            ->andThrow(new BindException('Bind failed'));

        $this->app->instance(LdapConnectionService::class, $ldap);

        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => 'WrongPassword',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'ldap_password' => 'LDAP bind failed. Check the username and password.',
        ]);
    }

    public function test_connection_exception_returns_an_exception(): void
    {
        $this->actAsAdminUser();

        $ldap = Mockery::mock(LdapConnectionService::class);

        $ldap->shouldReceive('fromConfiguration')
            ->once()
            ->andThrow(new ConnectionException('Connection failed'));

        $this->app->instance(LdapConnectionService::class, $ldap);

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

        $connection = Mockery::mock(Connection::class);

        $connection->shouldReceive('connect')
            ->once()
            ->andReturnNull();

        $ldap = Mockery::mock(LdapConnectionService::class);

        $ldap->shouldReceive('fromConfiguration')
            ->once()
            ->andReturn($connection);

        $ldap->shouldReceive('detectDirectoryType')
            ->once()
            ->andReturn('openldap');

        $ldap->shouldReceive('getUserIdentifiers')
            ->once()
            ->andThrow(new LdapRecordException('LDAP search failed'));

        $this->app->instance(LdapConnectionService::class, $ldap);

        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => 'dc=changed,dc=local',
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'domain_name' => 'Could not read users from the LDAP directory. Check the domain and directory type.',
        ]);
    }

    public function test_unexpected_exception_returns_an_exception(): void
    {
        $connection = Mockery::mock(Connection::class);

        $connection->shouldReceive('connect')
            ->once()
            ->andReturnNull();

        $this->actAsAdminUser();

        $ldap = Mockery::mock(LdapConnectionService::class);

        $ldap->shouldReceive('fromConfiguration')
            ->once()
            ->andReturn($connection);

        $ldap->shouldReceive('detectDirectoryType')
            ->once()
            ->andThrow(new \RuntimeException('Unexpected error'));

        $this->app->instance(LdapConnectionService::class, $ldap);

        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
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

        User::factory()->create([
            'ldap' => true,
            'ldap_identifier' => 'new-entry-id',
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
        $newDomain = 'dc=changed,dc=local';
        $connection = Mockery::mock(Connection::class);

        $connection->shouldReceive('connect')
            ->once()
            ->andReturnNull();

        $ldap = Mockery::mock(LdapConnectionService::class);

        $ldap->shouldReceive('fromConfiguration')
            ->once()
            ->withArgs(function (array $config) use ($newDomain, $domainController) {
                return $config['domain_name'] === $newDomain
                    && $config['use_tls'] === true
                    && $config['use_starttls'] === false
                    && $config['password'] === $domainController->password;
            })
            ->andReturn($connection);

        $ldap->shouldReceive('detectDirectoryType')
            ->once()
            ->with($connection)
            ->andReturn('openldap');

        $ldap->shouldReceive('getUserIdentifiers')
            ->once()
            ->with($connection, 'openldap')
            ->andReturn([
                'identifiers' => ['new-entry-id'],
                'emails' => [],
            ]);

        $this->instance(LdapConnectionService::class, $ldap);

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $newDomain,
            'username' => $domainController->username,
            'ldap_password' => null,
            'use_tls' => true,
            'use_starttls' => false,
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertRedirect(route('admin'));

        $response->assertSessionHas('success', 'LDAP settings updated.');

        $this->assertDatabaseHas('users', [
            'ldap_identifier' => 'new-entry-id',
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

        User::factory()->create([
            'ldap' => true,
            'ldap_identifier' => null,
            'email' => 'keep.me@example.test',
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

        $newDomain = 'dc=changed,dc=local';

        $connection = Mockery::mock(Connection::class);

        $connection->shouldReceive('connect')
            ->once()
            ->andReturnNull();

        $ldap = Mockery::mock(LdapConnectionService::class);

        $ldap->shouldReceive('fromConfiguration')
            ->once()
            ->andReturn($connection);

        $ldap->shouldReceive('detectDirectoryType')
            ->once()
            ->with($connection)
            ->andReturn('openldap');

        $ldap->shouldReceive('getUserIdentifiers')
            ->once()
            ->with($connection, 'openldap')
            ->andReturn([
                'identifiers' => [],
                'emails' => ['keep.me@example.test'],
            ]);

        $this->instance(LdapConnectionService::class, $ldap);

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $newDomain,
            'username' => $domainController->username,
            'ldap_password' => null,
            'use_tls' => true,
            'use_starttls' => false,
        ]);

        $response->assertSessionHasNoErrors();

        $response->assertRedirect(route('admin'));

        $this->assertDatabaseHas('users', [
            'email' => 'keep.me@example.test',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'delete.me@example.test',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'local.user@example.test',
        ]);
    }
}
