<?php

namespace Tests\Browser;

use App\Models\Meta;
use Illuminate\Support\Facades\Cache;

function fillSetupFormFirstPage(array $overrides = [])
{
    $data = ['name' => 'testuser',
        'email' => 'testuser@example.com',
        'password' => 'password',
        'password_confirmation' => 'password', ...$overrides];

    return visit('/setup')
        ->fill('name', $data['name'])
        ->fill('email', $data['email'])
        ->fill('password', $data['password'])
        ->fill('password_confirmation', $data['password_confirmation']);
}

function fillSetupFormLastPage(array $overrides = [])
{
    $data = [
        'ip_address' => '127.0.0.1',
        'port' => '1389',
        'domain_name' => 'DC=test,DC=local',
        'username' => 'cn=administrator,dc=test,dc=local',
        'ldap_password' => 'Passw0rd',
        'use_tls' => false,
        'use_starttls' => true,
        'skip_certificate_verification' => true,
        ...$overrides,
    ];

    $page = fillSetupFormFirstPage()
        ->press('button[data-pest="setup-next"]')
        ->fill('ip_address', $data['ip_address'])
        ->fill('domain_name', $data['domain_name'])
        ->fill('username', $data['username'])
        ->fill('ldap_password', $data['ldap_password']);

    foreach (['use_tls', 'use_starttls', 'skip_certificate_verification'] as $checkbox) {
        $page = $data[$checkbox]
            ? $page->check($checkbox)
            : $page->uncheck($checkbox);
    }

    $page->fill('port', $data['port'])
        ->press('button[data-pest="setup-testldap"]');

    return $page
        ->assertPresent('span[data-pest="toast-message"]')
        ->assertPresent('select[name="directory_type"]');
}

beforeEach(function () {
    Meta::set('setup_complete', 0);
    Cache::forget('setup_complete');
});

describe('setup form first page', function () {
    it('displays setup form if meta key is set to 0', function () {
        visit('/setup')
            ->assertSee('Create the first admin user')
            ->assertNoJavaScriptErrors();
    });

    it('allows me to continue with valid form entries', function () {
        fillSetupFormFirstPage()
            ->press('button[data-pest="setup-next"]')
            ->assertAttribute('xpath=/html/body/div/div[2]/div/ul/li[2]', 'class', 'step step-primary');
    });

    it('does not allow an invalid email address to be used for the first user', function () {
        fillSetupFormFirstPage(['email' => 'not a correct email'])
            ->press('button[data-pest="setup-next"]')
            ->assertSee('Must be a valid email.');
    });

    it('does not let me continue if the password and confirmation do not match', function () {
        fillSetupFormFirstPage(['password_confirmation' => 'notthesame'])
            ->press('button[data-pest="setup-next"]')
            ->assertSee('Passwords do not match.');
    });

    it('does not let me continue if all fields are empty', function () {
        fillSetupFormFirstPage([
            'name' => '',
            'email' => '',
            'password' => '',
            'password_confirmation' => '',
        ])
            ->press('button[data-pest="setup-next"]')
            ->assertSee('Name is required.')
            ->assertSee('Email is required.')
            ->assertSee('Password is required.');
    });
});

describe('setup form second page', function () {
    it('displays the second page of the setup form if the first is filed out correctly', function () {
        fillSetupFormFirstPage()
            ->press('button[data-pest="setup-next"]')
            ->assertSee('Domain controller settings');
    });

    it('allows a valid domain controller to be added', function () {
        fillSetupFormLastPage()
            ->assertSeeIn('span[data-pest="toast-message"]', 'Successfully connected to the LDAP server.')
            ->press('button[data-pest="setup-next"]')
            ->assertAttribute('xpath=/html/body/div/div[2]/div/ul/li[3]', 'class', 'step step-primary');
    });

    it('does not allow an invalid ip address that has no domain controller', function () {
        fillSetupFormLastPage(['ip_address' => '1.1.1.1'])
            ->assertSeeIn('span[data-pest="toast-message"]', 'Could not connect to the LDAP server. Check the address, port, and TLS settings.');
    });
});
