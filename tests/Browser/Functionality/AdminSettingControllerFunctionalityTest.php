<?php

use App\Models\DomainController;
use App\Models\Setting;
use App\Models\User;
use App\Services\LdapConnectionService;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;

beforeEach(function () {
    User::factory()->create([
        'name' => 'Admin Settings Test User',
        'email' => 'admin.settings.test@example.com',
    ])->assignRole('admin');

    $this->actingAs(User::where('email', 'admin.settings.test@example.com')->firstOrFail());
});

describe('admin settings', function () {
    it('saves settings from the settings form', function () {
        visit('/admin')
            ->fill('input[name="settings[rooms_ou]"]', 'classrooms')
            ->select('select[name="settings[default_theme]"]', 'dark')
            ->click('form[action*="/admin/settings"] button[type="submit"]')
            ->assertSee('Settings updated.')
            ->assertNoJavaScriptErrors();

        expect(Setting::get('rooms_ou'))->toBe('classrooms')
            ->and(Setting::get('default_theme'))->toBe('dark');
    });

    it('requires confirmation before disabling local authentication', function () {
        visit('/admin')
            ->select('select[name="settings[local_auth_enabled]"]', 'false')
            ->assertVisible('#local_auth_modal')
            ->assertSeeIn('#local_auth_modal', 'Disable Local Authentication?')
            ->click('#local_auth_modal button.btn-warning')
            ->assertSeeIn('#local_auth_modal', 'Final confirmation:')
            ->click('#local_auth_modal button.btn-error')
            ->assertSee('Settings updated.')
            ->assertNoJavaScriptErrors();

        expect(Setting::get('local_auth_enabled'))->toBe('false');
    });

    it('cancels local authentication changes from either confirmation step', function () {
        visit('/admin')
            ->select('select[name="settings[local_auth_enabled]"]', 'false')
            ->click('#local_auth_modal div[x-show="step === 1"] button.btn-ghost')
            ->assertScript("document.querySelector('#local_auth_modal').open", false)
            ->assertScript(
                "document.querySelector('select[name=\"settings[local_auth_enabled]\"]').value",
                'true'
            )
            ->select('select[name="settings[local_auth_enabled]"]', 'false')
            ->click('#local_auth_modal button.btn-warning')
            ->click('#local_auth_modal div[x-show="step === 2"] button.btn-ghost')
            ->assertScript("document.querySelector('#local_auth_modal').open", false)
            ->assertScript(
                "document.querySelector('select[name=\"settings[local_auth_enabled]\"]').value",
                'true'
            )
            ->assertNoJavaScriptErrors();

        expect(Setting::get('local_auth_enabled'))->toBe('true');
    });

    it('rejects invalid setting values without changing saved values', function () {
        $this->patch(route('admin.settings.update'), [
            'settings' => [
                'rooms_ou' => 1234,
                'default_theme' => 'invalid_theme',
            ],
        ])->assertSessionHasErrors();

        expect(Setting::get('rooms_ou'))->toBe('rooms')
            ->and(Setting::get('default_theme'))->toBe('light');
    });
});

describe('LDAP settings', function () {
    it('saves a verified LDAP connection and a new password', function () {
        $domainController = DomainController::firstOrFail();

        visit('/admin')
            ->fill('input[name="ip_address"]', '127.0.0.1')
            ->fill('input[name="port"]', '1636')
            ->fill('input[name="domain_name"]', $domainController->domain_name)
            ->fill('input[name="username"]', 'cn=administrator,dc=test,dc=local')
            ->fill('input[name="ldap_password"]', 'Passw0rd')
            ->check('input[type="checkbox"][name="use_tls"]')
            ->check('input[type="checkbox"][name="skip_certificate_verification"]')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('LDAP settings updated.')
            ->assertNoJavaScriptErrors();

        $domainController->refresh();

        expect($domainController->port)->toBe(1636)
            ->and($domainController->use_tls)->toBeTrue()
            ->and($domainController->password)->toBe('Passw0rd')
            ->and($domainController->directory_type)->toBe('openldap');
    });

    it('removes LDAP users not found when changing directory domains', function () {
        $staleUser = User::factory()->create([
            'email' => 'stale.directory.user@example.com',
            'ldap' => true,
            'ldap_identifier' => 'stale-entry-id',
        ]);
        $domainController = DomainController::firstOrFail();
        $originalPassword = $domainController->getRawOriginal('password');

        visit('/admin')
            ->fill('input[name="ip_address"]', '127.0.0.1')
            ->fill('input[name="port"]', '1636')
            ->fill('input[name="domain_name"]', 'ou=users,dc=test,dc=local')
            ->fill('input[name="username"]', $domainController->username)
            ->check('input[type="checkbox"][name="use_tls"]')
            ->check('input[type="checkbox"][name="skip_certificate_verification"]')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('LDAP settings updated.')
            ->assertNoJavaScriptErrors();

        $this->assertDatabaseMissing('users', ['id' => $staleUser->id]);
        $this->assertDatabaseHas('domain_controllers', [
            'id' => $domainController->id,
            'domain_name' => 'ou=users,dc=test,dc=local',
        ]);
        expect($domainController->fresh()->getRawOriginal('password'))->toBe($originalPassword);
    });

    it('shows a bind error and leaves LDAP settings unchanged', function () {
        $domainController = DomainController::firstOrFail();
        $oldAddress = $domainController->ip_address;

        visit('/admin')
            ->fill('input[name="ip_address"]', '127.0.0.1')
            ->fill('input[name="port"]', '1636')
            ->fill('input[name="domain_name"]', $domainController->domain_name)
            ->fill('input[name="username"]', $domainController->username)
            ->fill('input[name="ldap_password"]', 'invalid-password')
            ->check('input[type="checkbox"][name="use_tls"]')
            ->check('input[type="checkbox"][name="skip_certificate_verification"]')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('LDAP bind failed. Check the username and password.')
            ->assertNoJavaScriptErrors();

        expect($domainController->fresh()->ip_address)->toBe($oldAddress);
    });

    it('requires exactly one LDAP transport and validates the port', function () {
        $payload = [
            'ip_address' => '127.0.0.1',
            'port' => 1636,
            'domain_name' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'ldap_password' => 'Passw0rd',
            'skip_certificate_verification' => true,
        ];

        $this->patch(route('admin.ldap.update'), [
            ...$payload,
            'use_tls' => true,
            'use_starttls' => true,
        ])->assertSessionHasErrors([
            'use_tls' => 'Choose either LDAPS or StartTLS, not both.',
        ]);

        $this->patch(route('admin.ldap.update'), $payload)
            ->assertSessionHasErrors([
                'use_tls' => 'Select either LDAPS or StartTLS.',
            ]);

        $this->patch(route('admin.ldap.update'), [
            ...$payload,
            'port' => 70000,
            'use_tls' => true,
        ])->assertSessionHasErrors('port');
    });

    it('shows a client-side transport error and keeps the transport choices mutually exclusive', function () {
        visit('/admin')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('Select either LDAPS or StartTLS.')
            ->check('input[type="checkbox"][name="use_tls"]')
            ->check('input[type="checkbox"][name="use_starttls"]')
            ->assertScript(
                "document.querySelector('input[type=\"checkbox\"][name=\"use_tls\"]').checked",
                false
            )
            ->assertScript(
                "document.querySelector('input[type=\"checkbox\"][name=\"use_starttls\"]').checked",
                true
            )
            ->assertNoJavaScriptErrors();
    });

    it('sets the standard LDAP port when changing the transport', function () {
        visit('/admin')
            ->uncheck('input[type="checkbox"][name="use_tls"]')
            ->uncheck('input[type="checkbox"][name="use_starttls"]')
            ->check('input[type="checkbox"][name="use_tls"]')
            ->assertScript("document.querySelector('input[name=\"port\"]').value", '636')
            ->uncheck('input[type="checkbox"][name="use_tls"]')
            ->check('input[type="checkbox"][name="use_starttls"]')
            ->assertScript("document.querySelector('input[name=\"port\"]').value", '389')
            ->assertNoJavaScriptErrors();
    });

    it('shows a friendly message when the LDAP server cannot be reached', function () {
        $this->app->instance(LdapConnectionService::class, new class extends LdapConnectionService
        {
            public function fromConfiguration(array $configuration): Connection
            {
                throw new ConnectionException('Connection failed');
            }
        });

        $domainController = DomainController::firstOrFail();

        visit('/admin')
            ->fill('input[name="ip_address"]', '127.0.0.1')
            ->fill('input[name="port"]', (string) $domainController->port)
            ->fill('input[name="domain_name"]', $domainController->domain_name)
            ->fill('input[name="username"]', $domainController->username)
            ->check('input[type="checkbox"][name="use_tls"]')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('Could not connect to the LDAP server. Check the address, port, and TLS settings.')
            ->assertNoJavaScriptErrors();
    });

    it('shows a friendly message when the directory cannot be read', function () {
        $this->app->instance(LdapConnectionService::class, new class extends LdapConnectionService
        {
            public function fromConfiguration(array $configuration): Connection
            {
                throw new LdapRecordException('Directory read failed');
            }
        });

        $domainController = DomainController::firstOrFail();

        visit('/admin')
            ->fill('input[name="ip_address"]', '127.0.0.1')
            ->fill('input[name="port"]', (string) $domainController->port)
            ->fill('input[name="domain_name"]', 'ou=users,dc=test,dc=local')
            ->fill('input[name="username"]', $domainController->username)
            ->check('input[type="checkbox"][name="use_tls"]')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('Could not read users from the LDAP directory. Check the domain and directory type.')
            ->assertNoJavaScriptErrors();
    });

    it('shows a friendly message when the directory type cannot be verified', function () {
        $this->app->instance(LdapConnectionService::class, new class extends LdapConnectionService
        {
            public function fromConfiguration(array $configuration): Connection
            {
                throw new RuntimeException('Unexpected error');
            }
        });

        $domainController = DomainController::firstOrFail();

        visit('/admin')
            ->fill('input[name="ip_address"]', '127.0.0.1')
            ->fill('input[name="port"]', (string) $domainController->port)
            ->fill('input[name="domain_name"]', $domainController->domain_name)
            ->fill('input[name="username"]', $domainController->username)
            ->check('input[type="checkbox"][name="use_tls"]')
            ->click('form[action*="/admin/ldap"] button[type="submit"]')
            ->assertSee('Could not verify the LDAP directory type.')
            ->assertNoJavaScriptErrors();
    });
});
