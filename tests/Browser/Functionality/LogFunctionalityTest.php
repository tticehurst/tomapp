<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $this->user = User::factory()->create([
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
        actingAs($this->user);

        visit('/register')
            ->fill('name', 'local user')
            ->fill('email', 'local.user@example.com')
            ->fill('password', 'password')
            ->fill('password_confirmation', 'password')
            ->click('[data-pest="register-submit"]')
            ->assertPathIsNot('/register')
            ->navigate('/admin/logs')
            ->assertSee('Local user created')
            ->assertNoJavaScriptErrors();
    });
});
