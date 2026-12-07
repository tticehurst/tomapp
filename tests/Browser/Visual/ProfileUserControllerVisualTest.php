<?php

use App\Models\User;

beforeEach(function () {
    $user = User::factory()->create([
        'name' => 'Profile Visual Owner',
        'email' => 'profile.visual.owner@example.com',
    ]);

    $this->actingAs($user);
});

describe('visual regression tests - profile', function () {
    it('shows the owner details and editable profile form', function () {
        visit('/profile')
            ->assertSee('Profile Visual Owner')
            ->click('button:has-text("Edit Profile")')
            ->assertVisible('input[name="name"]')
            ->assertVisible('input[name="email"]')
            ->assertAttribute('input[name="email"]', 'value', 'profile.visual.owner@example.com')
            ->assertVisible('input[name="password"]')
            ->assertVisible('input[name="profile_icon"]')
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it('shows LDAP-managed profile fields as read-only', function () {
        $ldapUser = User::factory()->create([
            'name' => 'LDAP Visual Owner',
            'email' => 'ldap.visual.owner@example.com',
            'ldap' => true,
            'ldap_identifier' => 'ldap-visual-owner',
        ]);
        $this->actingAs($ldapUser);

        visit('/profile')
            ->assertSee('LDAP')
            ->click('button:has-text("Edit Profile")')
            ->assertSee('Managed by LDAP')
            ->assertDisabled('input[name="name"]')
            ->assertDisabled('input[name="email"]')
            ->assertMissing('input[name="password"]')
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it('keeps the profile details within a mobile viewport', function () {
        visit('/profile')
            ->resize(375, 812)
            ->assertSee('Profile Visual Owner')
            ->assertPresent('img[alt="Avatar of Profile Visual Owner"]')
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });
});
