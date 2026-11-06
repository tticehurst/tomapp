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
}
