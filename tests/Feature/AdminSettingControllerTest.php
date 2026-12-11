<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\Room;
use App\Models\User;
use App\Services\LdapConnectionService;
use App\Services\NewLdapConnection;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminSettingControllerTest extends TestCase
{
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

    public function test_admin_can_test_a_directory_and_nonexistent_base_dns_are_rejected(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $payload = [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ];

        $this->postJson(route('setup.test-ldap'), $payload)
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Connection successful.',
                'directory_type' => 'openldap',
            ]);

        $this->postJson(route('setup.test-ldap'), [
            ...$payload,
            'domain_name' => 'ou=does-not-exist,dc=test,dc=local',
        ])->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'message' => 'Could not read the LDAP directory or detect its type.',
            ]);

        $this->assertSame($domainController->domain_name, $domainController->fresh()->domain_name);
    }

    public function test_ldap_settings_reject_a_nonexistent_base_dn_without_persisting_it(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingDomain = $domainController->domain_name;

        $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'ou=does-not-exist,dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ])->assertSessionHasErrors([
            'domain_name' => 'Could not read users from the LDAP directory. Check the domain and directory type.',
        ]);

        $this->assertSame($existingDomain, $domainController->fresh()->domain_name);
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

    /** @return array<string, array{string, string}> */
    public static function bindFailureProvider(): array
    {
        return [
            'wrong password' => ['cn=administrator,dc=test,dc=local', 'invalid-password'],
            // A bind DN that does not exist on the real server makes the bind fail.
            'bind DN that does not exist' => ['cn=nobody,dc=test,dc=local', 'Passw0rd'],
        ];
    }

    #[DataProvider('bindFailureProvider')]
    public function test_failed_ldap_bind_is_rejected_before_persistence(string $username, string $password): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingAddress = $domainController->ip_address;
        $existingUsername = $domainController->username;

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => $domainController->domain_name,
            'username' => $username,
            'ldap_password' => $password,
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertSessionHasErrors([
            'ldap_password' => 'LDAP bind failed. Check the username and password.',
        ]);

        $unchanged = DomainController::firstOrFail();
        $this->assertSame($existingAddress, $unchanged->ip_address);
        $this->assertSame($existingUsername, $unchanged->username);
    }

    /** @return array<string, array{array<string, bool>, string}> */
    public static function invalidTransportProvider(): array
    {
        return [
            'LDAPS and StartTLS both enabled' => [
                ['use_tls' => true, 'use_starttls' => true],
                'Choose either LDAPS or StartTLS, not both.',
            ],
            'no transport selected' => [
                [],
                'Select either LDAPS or StartTLS.',
            ],
        ];
    }

    /** @param array<string, bool> $transport */
    #[DataProvider('invalidTransportProvider')]
    public function test_exactly_one_transport_must_be_selected(array $transport, string $message): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), array_merge([
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
        ], $transport));

        $response->assertSessionHasErrors([
            'use_tls' => $message,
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
            'domain_name' => 'ou=users,dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'use_tls' => true,
            'skip_certificate_verification' => true,
        ]);

        $response->assertRedirect(route('admin'));
        $this->assertDatabaseMissing('users', ['id' => $oldUser->id]);
    }

    public function test_connection_exception_returns_an_exception(): void
    {
        $this->actAsAdminUser();

        // The real server can't be made to raise a ConnectionException on demand
        // (an unreachable host surfaces as a BindException), so this one uses a
        // hand-written fake service instead of a Mockery mock.
        $this->app->instance(LdapConnectionService::class, new class extends LdapConnectionService
        {
            /** @param array{ip_address: string, port: int, domain_name: string, username: string, password: string, use_starttls: bool, use_tls: bool, skip_certificate_verification: bool} $configuration */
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

    public function test_update_rooms_validates_data_correctly(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $target = User::factory()->create();
        $rooms = Room::factory()->count(2)->create();

        $url = route('admin.user.rooms', $target); // adjust route name

        $this->actingAs($admin)->from('/back');

        // Valid: existing room IDs
        $this->patch($url, ['rooms' => $rooms->pluck('id')->all()])
            ->assertRedirect('/back')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        // Empty array: custom error, not a validator error
        $this->patch($url, ['rooms' => []])
            ->assertRedirect('/back')
            ->assertSessionHasErrors('error');

        // Missing key: same custom error
        $this->patch($url, [])
            ->assertSessionHasErrors('error');

        // Not an array
        $this->patch($url, ['rooms' => 'not-an-array'])
            ->assertSessionHasErrors('rooms');

        // Non-integer item
        $this->patch($url, ['rooms' => ['abc']])
            ->assertSessionHasErrors('rooms.0');

        // Nonexistent room ID
        $this->patch($url, ['rooms' => [999999]])
            ->assertSessionHasErrors('rooms.0');

        // Mixed: only the bad index errors
        $this->patch($url, ['rooms' => [$rooms->first()->id, 999999]])
            ->assertSessionHasErrors('rooms.1')
            ->assertSessionDoesntHaveErrors('rooms.0');
    }
}
