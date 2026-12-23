<?php

use App\Models\Setting;

describe("visual regression tests - login form", function () {
    it("associates labels with their login fields", function (string $for, string $text, string $selector) {
        visit("/login")
            ->assertPresent("label[for=\"$for\"]")
            ->assertSeeIn("label[for=\"$for\"]", $text)
            ->assertPresent($selector)
            ->assertNoJavaScriptErrors();
    })->with([
        "Email" => ["for" => "email", "text" => "Email", "selector" => 'input#email[type="email"][name="email"]'],
        "Password" => [
            "for" => "password",
            "text" => "Password",
            "selector" => 'input#password[type="password"][name="password"]'
        ],
        "Remember me" => [
            "for" => "remember_me",
            "text" => "Remember me",
            "selector" => 'input#remember_me[type="checkbox"][name="remember"]'
        ]
    ]);

    it("renders local login mode and matches its desktop appearance", function () {
        Setting::set("local_auth_enabled", true);

        visit("/login")
            ->assertVisible("#email")
            ->assertEnabled("#email")
            ->assertMissing("#username")
            ->assertDisabled("#username")
            ->assertVisible("#password")
            ->assertVisible("#remember_me")
            ->assertSeeIn('label[for="auth_type"]', "Local")
            ->assertSeeIn('label[for="auth_type"]', "LDAP")
            ->assertScript("document.querySelector('#auth_type').checked", false)
            ->resize(1280, 800)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("renders LDAP login mode and matches its desktop appearance", function () {
        Setting::set("local_auth_enabled", true);

        visit("/login")
            ->check("input#auth_type")
            ->assertVisible("#username")
            ->assertEnabled("#username")
            ->assertSeeIn('label[for="username"]', "Username")
            ->assertMissing("#email")
            ->assertDisabled("#email")
            ->assertVisible("#password")
            ->assertVisible("#remember_me")
            ->assertScript("document.querySelector('#auth_type').checked", true)
            ->resize(1280, 800)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("defaults to LDAP login mode when local authentication is disabled", function () {
        Setting::set("local_auth_enabled", false);

        visit("/login")
            ->assertPresent('label[for="auth_type"]')
            ->assertSeeIn('label[for="auth_type"]', "LDAP")
            ->assertDontSeeIn('label[for="auth_type"]', "Local")
            ->assertNotPresent("#auth_type")
            ->assertVisible("#username")
            ->assertEnabled("#username")
            ->assertMissing("#email")
            ->assertDisabled("#email")
            ->resize(1280, 800)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });

    it("keeps the login card within a mobile viewport", function () {
        Setting::set("local_auth_enabled", true);

        visit("/login")
            ->resize(375, 812)
            ->assertVisible(".card")
            ->assertVisible("#email")
            ->assertScript(
                "document.querySelector('.card').getBoundingClientRect().left >= 0 && document.querySelector('.card').getBoundingClientRect().right <= window.innerWidth"
            )
            ->assertScript("document.documentElement.scrollWidth <= window.innerWidth", true)
            ->assertScreenshotMatches(false)
            ->assertNoJavaScriptErrors();
    });
});
