<?php

namespace Tests\Feature;

use App\Models\DomainController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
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
            'port' => 3389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'skip_certificate_verification' => true,
            'directory_type' => 'openldap',
        ]);

        $response->assertRedirect(route('admin'));
        $response->assertSessionHas('success', 'LDAP settings updated.');

        $domainController = DomainController::firstOrFail();
        $this->assertSame('127.0.0.1', $domainController->ip_address);
        $this->assertSame(3389, $domainController->port);
        $this->assertFalse($domainController->use_tls);
        $this->assertFalse($domainController->use_starttls);
        $this->assertTrue($domainController->skip_certificate_verification);
        $this->assertSame('Passw0rd', $domainController->password);
    }

    public function test_updating_ldap_settings_without_a_password_keeps_the_existing_password(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();
        $existingPassword = $domainController->password;

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => $domainController->ip_address,
            'port' => $domainController->port,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'directory_type' => $domainController->directory_type,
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
            'port' => 3389,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'invalid-password',
            'directory_type' => 'openldap',
        ]);

        $response->assertSessionHasErrors([
            'ldap_password' => 'LDAP bind failed. Check the username and password.',
        ]);
        $this->assertSame($existingAddress, DomainController::firstOrFail()->ip_address);
    }

    public function test_directory_type_must_match_the_detected_ldap_server(): void
    {
        $this->actAsAdminUser();
        $domainController = DomainController::firstOrFail();

        $response = $this->patch(route('admin.ldap.update'), [
            'ip_address' => '127.0.0.1',
            'port' => 3389,
            'domain_name' => $domainController->domain_name,
            'username' => $domainController->username,
            'ldap_password' => $domainController->password,
            'directory_type' => 'activedirectory',
        ]);

        $response->assertSessionHasErrors('directory_type');
        $this->assertSame('openldap', DomainController::firstOrFail()->directory_type);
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
            'port' => 3389,
            'domain_name' => 'dc=other,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'directory_type' => 'openldap',
        ]);

        $response->assertRedirect(route('admin'));
        $this->assertDatabaseMissing('users', ['id' => $oldUser->id]);
    }
}
