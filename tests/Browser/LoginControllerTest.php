<?php

namespace Tests\Browser;

use App\Models\User;
use Pest\Browser\Api\Webpage;
use Tests\TestCase;

const LOGIN_SUBMIT = '[data-pest="login-submit"]';
const AUTH_TYPE = '[data-pest="auth_type"]';

function loginLocal(string $email, string $password): Webpage
{
    return visit('/login')
        ->fill('email', $email)
        ->fill('password', $password)
        ->click(LOGIN_SUBMIT);
}

function loginLdap(string $username, string $password): Webpage
{
    return visit('/login')
        ->check(AUTH_TYPE)
        ->fill('username', $username)
        ->fill('password', $password)
        ->click(LOGIN_SUBMIT);
}

describe('local login', function () {
    it('shows an error for invalid credentials', function () {
        loginLocal('invaliduser@invaliddomain.com', 'invalidpassword')
            ->assertSee('These credentials do not match our records.')
            ->assertNoJavaScriptErrors();
    });

    it('logs in with a valid user', function () {
        User::factory()->create([
            'name' => 'testuser',
            'email' => 'testuser@example.com',
            'password' => bcrypt('password'),
        ]);

        loginLocal('testuser@example.com', 'password')
            ->assertSee('Welcome back testuser!')
            ->assertNoJavaScriptErrors();
    });
});

describe('ldap login', function () {
    it('shows an error for invalid credentials', function () {
        loginLdap('invaliduser', 'invalidpassword')
            ->assertSee('These credentials do not match our records.')
            ->assertNoJavaScriptErrors();
    });

    it('logs in with a valid user', function () {
        loginLdap('testuser', 'Passw0rd')
            ->assertSee('Welcome back testuser!')
            ->assertNoJavaScriptErrors();
    });

    it('rejects a user outside the tomapp users group', function () {
        loginLdap('not in login group', 'Passw0rd')
            ->assertSee('Your account is not a member of the tomapp users group.')
            ->assertNoJavaScriptErrors();
    });
})->group('ldap');

describe('unverified user', function () {
    beforeEach(function () {
        /** @var TestCase&object{unverified: User} $this */
        $this->unverified = User::factory()->unverified()->create([
            'password' => bcrypt('Passw0rd'),
        ]);
    });

    it('sees the verification page after logging in', function () {
        loginLocal($this->unverified->email, 'Passw0rd')
            ->assertSee('Verify your email address')
            ->assertNoJavaScriptErrors();
    });

    it('is redirected to verification when going elsewhere', function () {
        $this->actingAs($this->unverified);

        visit('/')
            ->assertRoute('verification.notice')
            ->assertSee('Verify your email address')
            ->assertNoJavaScriptErrors();
    });
});
