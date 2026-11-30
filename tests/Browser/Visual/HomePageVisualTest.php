<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function () {
    $user = User::factory()->create([
        'name' => 'visual test user',
        'email' => 'visual.test.user@example.com',
        'logged_in_at' => now(),
    ])->assignRole('admin');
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

    it('shows seconds since logged in on the header', function () {
        visit('/')
            ->assertSeeIn('span[data-pest="navbar-login-timer"]', 's ago');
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

describe('sidebar visuals', function () {
    it('shows buttons for the following pages when admin user', function (string $selector, string $text) {
        visit('/')
            ->assertPresent($selector)
            ->assertSee($text);
    })->with([
        'Home' => ['selector' => 'a[data-pest="sidebar-home"]', 'text' => 'Home'],
        'Profile' => ['selector' => 'a[data-pest="sidebar-profile"]', 'text' => 'Profile'],
        'Admin' => ['selector' => 'a[data-pest="sidebar-admin"]', 'text' => 'Admin'],
        'Reports' => ['selector' => 'a[data-pest="sidebar-reports"]', 'text' => 'Reports'],
        'Inventory' => ['selector' => 'a[data-pest="sidebar-inventory"]', 'text' => 'Inventory'],
        'Logs' => ['selector' => 'a[data-pest="sidebar-logs"]', 'text' => 'Logs'],
        'Add local user' => ['selector' => 'a[data-pest="sidebar-register"]', 'text' => 'Add local user'],
    ]);

    it('does not show buttons for the following pages when non-admin user', function (string $selector, string $text) {
        $user = User::factory()->create();
        actingAs($user);
        visit('/')
            ->assertNotPresent($selector)
            ->assertDontSee($text);
    })->with([
        'Admin' => ['selector' => 'a[data-pest="sidebar-admin"]', 'text' => 'Admin'],
        'Reports' => ['selector' => 'a[data-pest="sidebar-reports"]', 'text' => 'Reports'],
        'Inventory' => ['selector' => 'a[data-pest="sidebar-inventory"]', 'text' => 'Inventory'],
        'Logs' => ['selector' => 'a[data-pest="sidebar-logs"]', 'text' => 'Logs'],
        'Add local user' => ['selector' => 'a[data-pest="sidebar-register"]', 'text' => 'Add local user'],
    ]);

    it('has a button and text on the sidebar to change theme', function () {
        visit('/')
            ->assertPresent('span[data-pest="sidebar-theme-text"]')
            ->assertPresent('input[data-pest="sidebar-theme-toggle"]');
    });

    it('shows the correct theme text on the sidebar based on the current theme', function () {
        $page = visit('/');

        $page->assertPathIs('/')
            ->assertSeeIn('span[data-pest="sidebar-theme-text"]', 'Light Mode')
            ->click('text=Allow cookies')
            ->click('input[data-pest="sidebar-theme-toggle"]')
            ->assertSeeIn('span[data-pest="sidebar-theme-text"]', 'Dark Mode');
    });
});

describe('page body visuals', function () {
    it('shows a card for the following sections when logged in', function (string $selector, string $text) {
        visit('/')
            ->assertPresent($selector)
            ->assertSee($text);
    })->with([
        'My rooms' => ['selector' => 'div[data-pest="my-rooms-card"]', 'text' => 'My rooms'],
        'My students' => ['selector' => 'div[data-pest="my-students-card"]', 'text' => 'My students'],
    ]);
});
