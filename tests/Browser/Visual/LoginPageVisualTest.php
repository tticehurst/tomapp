<?php

use App\Models\User;

beforeEach(function () {
    User::factory()
        ->create([
            'name' => 'visual test user',
            'email' => 'visual.test.user@example.com',
            'logged_in_at' => now(),
        ])
        ->assignRole('admin');
});

describe('login form visual tests', function () {});
