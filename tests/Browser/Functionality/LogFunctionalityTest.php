<?php

use App\Models\Log;
use App\Models\User;

use function Pest\Laravel\actingAs;

const USER_NAME = "log functionality test user";
const USER_EMAIL = "log.functionality.test.user@example.com";

beforeEach(function () {
    User::factory()
        ->create([
            "name" => USER_NAME,
            "email" => USER_EMAIL,
            "password" => bcrypt("password")
        ])
        ->assignRole("admin");
});

describe("log creation test", function () {
    it("shows a log for a user being logged in", function () {
        visit("/login")
            ->fill("email", USER_EMAIL)
            ->fill("password", "password")
            ->click('[data-pest="login-submit"]')
            ->assertPathIsNot("/login")
            ->navigate("/admin/logs")
            ->assertSee("User logged in")
            ->assertNoJavaScriptErrors();
    });

    it("shows a log for a local user being created by an admin", function () {
        actingAs(User::where("email", USER_EMAIL)->firstOrFail());

        visit("/register")
            ->fill("name", "local user")
            ->fill("email", "local.user@example.com")
            ->fill("password", "password")
            ->fill("password_confirmation", "password")
            ->click('[data-pest="register-submit"]')
            ->assertPathIsNot("/register")
            ->navigate("/admin/logs")
            ->assertSee("User registered")
            ->assertNoJavaScriptErrors();
    });
});

describe("log filter test", function () {
    it("allows me to search for a log by name and have it return the expected log", function () {
        actingAs(User::where("email", USER_EMAIL)->firstOrFail());

        Log::factory()->count(10)->create();

        $log = Log::factory()->create([
            "log_content" => "This is a unique log content for testing search functionality."
        ]);

        expect($log->log_content)->toBe("This is a unique log content for testing search functionality.");

        visit("/admin/logs")
            ->fill("q", "unique log content")
            ->keys('input[name="q"]', ["Enter"])
            ->assertSee("This is a unique log content for testing search functionality.")
            ->assertDontSee("This log should not show up in the search results.")
            ->assertNoJavaScriptErrors();
    });

    it("allows me to filter logs by action and only get the expected result back", function () {
        actingAs(User::where("email", USER_EMAIL)->firstOrFail());

        Log::factory()->create(["action" => "action_a", "log_content" => "Content for A"]);
        Log::factory()->create(["action" => "action_b", "log_content" => "Content for B"]);
        visit("/admin/logs")
            ->assertSeeIn("ul.list", "Content for A")
            ->assertSeeIn("ul.list", "Content for B")
            ->click('[data-pest="log-action-dropdown"] [role="button"]')
            ->click('[data-pest="log-action-dropdown"] a[href*="action=action_a"]')
            ->assertSeeIn("ul.list", "Content for A")
            ->assertDontSeeIn("ul.list", "Content for B")
            ->assertNoJavaScriptErrors();
    });
});
