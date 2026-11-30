<?php

use App\Models\User;

beforeEach(function () {
    User::factory()->create([
        'name' => 'log functionality test user',
        'email' => 'log.functionality.test.user@example.com',
        'password' => bcrypt('password'),
    ])->assignRole('admin');
});

describe('log creation test', function () {
    it('shows a log for a user being logged in', function () {
        visit('/login')
            ->fill('email', 'log.functionality.test.user@example.com')
            ->fill('password', 'password')
            ->click('[data-pest="login-submit"]')
            ->assertPathIsNot('/login')
            ->navigate('/admin/logs')
            ->assertSee('User logged in')
            ->assertNoJavaScriptErrors();
    });

    it('shows a log for a local user being created by an admin', function () {
        visit('/register')
            ->fill('email', 'local.user@example.com')
            ->fill('password', 'password')
            ->click('[data-pest="register-submit"]')
            ->assertPathIsNot('/register')
            ->navigate('/admin/logs')
            ->assertSee('Local user created')
            ->assertNoJavaScriptErrors();
    });
});
