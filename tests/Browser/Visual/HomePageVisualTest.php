<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $user = User::factory()->create(['name' => 'visual test user', 'email' => 'visual.test.user@example.com'])->assignRole('admin');
    actingAs($user);
});

describe('navbar visuals', function () {
    it('shows the site title in the header and the correct page title text', function () {
        visit('/')
            ->assertSeeIn('a[data-pest="navbar-site-title"]', 'tomapp')
            ->assertSeeIn('p[data-pest="navbar-page-title"]', 'Welcome');
    });

    it('only shows my first name in the header', function () {
        visit('/')
            ->assertSeeIn('p[data-pest="username-navbar"]', 'Visual')
            ->assertDontSeeIn('p[data-pest="username-navbar"]', 'Visual Test User');
    });

    it('shows my first name on the header with a capital first letter', function () {
        visit('/')
            ->assertSeeIn('p[data-pest="username-navbar"]', 'Visual')
            ->assertScript(
                "document.querySelector('p[data-pest=\"username-navbar\"]')?.textContent.trim().split(' ')[0]",
                'Visual'
            );
    });

    it('shows 0s since logged in on the header', function () {
        visit('/')
            ->assertSeeIn('span[data-pest="navbar-login-timer"]', ' Logged in 0s ago');
    });

    it('shows a profile picture in the header with the correct src', function () {
        visit('/')
            ->assertPresent('img[data-pest="profile-picture-navbar"]')
            ->assertAttribute('img[data-pest="profile-picture-navbar"]', 'src', auth()->user()->profile_icon);
    });

    it('has a button on the header for the sidebar', function () {
        visit('/')
            ->assertPresent('button[data-pest="sidebar-button"]');
    });
});

describe('sidebar visuals', function () {});
