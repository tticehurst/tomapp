<?php

use App\Models\User;

beforeEach(function () {
    User::factory()
        ->create([
            "name" => "Admin Settings Visual User",
            "email" => "admin.settings.visual@example.com"
        ])
        ->assignRole("admin");

    $this->actingAs(User::where("email", "admin.settings.visual@example.com")->firstOrFail());
});

describe("visual regression tests - admin settings", function () {
    it("renders the settings and LDAP forms at desktop size", function () {
        visit("/admin")
            ->assertSee("Settings")
            ->assertPresent('input[name="settings[rooms_ou]"]')
            ->assertPresent('select[name="settings[local_auth_enabled]"]')
            ->assertPresent('select[name="settings[default_theme]"]')
            ->assertPresent('button[type="submit"]')
            ->assertSee("LDAP settings")
            ->assertPresent('input[name="ip_address"]')
            ->assertPresent('input[name="ldap_password"]')
            ->assertPresent('button[data-pest="admin-ldap-test"]')
            ->assertSee("Test Connection")
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("shows the successful LDAP connection test state", function () {
        visit("/admin")
            ->check('input[type="checkbox"][name="use_tls"]')
            ->fill('input[name="port"]', "1636")
            ->check('input[type="checkbox"][name="skip_certificate_verification"]')
            ->click('button[data-pest="admin-ldap-test"]')
            ->assertSeeIn("#ldap-test-status", "Connection successful. Detected: OpenLDAP.")
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("shows the local authentication confirmation dialog", function () {
        visit("/admin")
            ->select('select[name="settings[local_auth_enabled]"]', "false")
            ->assertVisible("#local_auth_modal")
            ->assertSeeIn("#local_auth_modal", "Disable Local Authentication?")
            ->assertSeeIn("#local_auth_modal", "You are about to disable local authentication")
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("shows the final local authentication confirmation state", function () {
        visit("/admin")
            ->select('select[name="settings[local_auth_enabled]"]', "false")
            ->click("#local_auth_modal button.btn-warning")
            ->assertSeeIn("#local_auth_modal", "Final confirmation:")
            ->assertSeeIn("#local_auth_modal", "Confirm — Disable Local Auth")
            ->resize(1280, 900)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("keeps the admin forms usable within a mobile viewport", function () {
        visit("/admin")
            ->resize(375, 812)
            ->assertVisible('input[name="settings[rooms_ou]"]')
            ->assertVisible('input[name="ip_address"]')
            ->assertVisible('button[data-pest="admin-ldap-test"]')
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });
});
