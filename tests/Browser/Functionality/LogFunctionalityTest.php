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
});
