<?php

namespace Tests\Browser;

use App\Models\DomainController;
use App\Models\Meta;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use Mockery\Exception\RuntimeException;
use Pest\Browser\Api\Webpage;

/**
 * @param  array{name?: string, email?: string, password?: string, password_confirmation?: string}  $overrides
 * @return Webpage
 */
function fillSetupFormFirstPage(array $overrides = [])
{
    $data = [
        "name" => "testuser",
        "email" => "testuser@example.com",
        "password" => "password",
        "password_confirmation" => "password",
        ...$overrides
    ];

    return visit("/setup")
        ->fill("name", $data["name"])
        ->fill("email", $data["email"])
        ->fill("password", $data["password"])
        ->fill("password_confirmation", $data["password_confirmation"]);
}

/**
 * @param  array{ip_address?: string, port?: string, domain_name?: string, username?: string, ldap_password?: string, use_tls?: bool, use_starttls?: bool, skip_certificate_verification?: bool}  $overrides
 * @return Webpage
 */
function fillSetupFormLastPage(array $overrides = [])
{
    $data = [
        "ip_address" => "127.0.0.1",
        "port" => "1389",
        "domain_name" => "DC=test,DC=local",
        "username" => "cn=administrator,dc=test,dc=local",
        "ldap_password" => "Passw0rd",
        "use_tls" => false,
        "use_starttls" => true,
        "skip_certificate_verification" => true,
        ...$overrides
    ];

    $page = fillSetupFormFirstPage()
        ->press('button[data-pest="setup-next"]')
        ->fill("ip_address", $data["ip_address"])
        ->fill("domain_name", $data["domain_name"])
        ->fill("username", $data["username"])
        ->fill("ldap_password", $data["ldap_password"]);

    foreach (["use_tls", "use_starttls", "skip_certificate_verification"] as $checkbox) {
        $page = $data[$checkbox] ? $page->check($checkbox) : $page->uncheck($checkbox);
    }

    $page->fill("port", $data["port"])->press('button[data-pest="setup-testldap"]');

    return $page->assertPresent('span[data-pest="toast-message"]')->assertPresent('select[name="directory_type"]');
}

beforeEach(function () {
    Meta::set("setup_complete", 0);
    Cache::forget("setup_complete");
});

describe("setup form first page", function () {
    it("displays setup form if meta key is set to 0", function () {
        visit("/setup")->assertSee("Create the first admin user")->assertNoJavaScriptErrors();
    });

    it("allows me to continue with valid form entries", function () {
        fillSetupFormFirstPage()
            ->press('button[data-pest="setup-next"]')
            ->assertAttribute("xpath=/html/body/div/div[2]/div/ul/li[2]", "class", "step step-primary");
    });

    it("does not allow an invalid email address to be used for the first user", function () {
        fillSetupFormFirstPage(["email" => "not a correct email"])
            ->press('button[data-pest="setup-next"]')
            ->assertSee("Must be a valid email.");
    });

    it("does not let me continue if the password and confirmation do not match", function () {
        fillSetupFormFirstPage(["password_confirmation" => "notthesame"])
            ->press('button[data-pest="setup-next"]')
            ->assertSee("Passwords do not match.");
    });

    it("does not let me continue if all fields are empty", function () {
        fillSetupFormFirstPage([
            "name" => "",
            "email" => "",
            "password" => "",
            "password_confirmation" => ""
        ])
            ->press('button[data-pest="setup-next"]')
            ->assertSee("Name is required.")
            ->assertSee("Email is required.")
            ->assertSee("Password is required.");
    });
});

describe("setup form second page", function () {
    it("displays the second page of the setup form if the first is filled out correctly", function () {
        fillSetupFormFirstPage()->press('button[data-pest="setup-next"]')->assertSee("Domain controller settings");
    });

    it("allows a valid domain controller to be added", function () {
        fillSetupFormLastPage()
            ->assertSeeIn('span[data-pest="toast-message"]', "Connection successful. Detected: OpenLDAP.")
            ->press('button[data-pest="setup-next"]')
            ->assertAttribute("xpath=/html/body/div/div[2]/div/ul/li[3]", "class", "step step-primary");
    });

    it("shows inline errors when next is pressed with empty directory fields", function () {
        fillSetupFormFirstPage()
            ->press('button[data-pest="setup-next"]')
            ->press('button[data-pest="setup-next"]')
            ->assertSee("IP address is required.")
            ->assertSee("Domain name is required.")
            ->assertSee("Username is required.")
            ->assertSee("You must test and confirm the connection before continuing.");
    });

    it("shows a toast for problems found when testing the connection", function (array $input, string $message) {
        fillSetupFormLastPage($input)->assertSeeIn('span[data-pest="toast-message"]', $message);
    })->with([
        // needs the Accept: application/json header in the blade fetch
        "empty ldap password" => [["ldap_password" => ""], "The ldap password field is required."],
        "neither use_tls nor use_starttls" => [
            ["use_tls" => false, "use_starttls" => false],
            "Choose either LDAPS or StartTLS."
        ],
        "ip address with no domain controller" => [
            ["ip_address" => "1.1.1.1", "port" => "389"],
            "Could not read the LDAP directory or detect its type."
        ],
        "bind failure" => [["username" => "cn=invalid,dc=test,dc=local"], "Bind failed: Invalid credentials."]
    ]);

    it("returns a friendly response when the connection throws", function (string $exception, string $message) {
        $this->mock(Connection::class, function ($mock) use ($exception) {
            $mock->shouldIgnoreMissing();
            $mock->shouldReceive("connect")->andThrow(new $exception("boom"));
        });

        fillSetupFormLastPage()->assertSeeIn('span[data-pest="toast-message"]', $message);
    })->with([
        "connection exception" => [
            ConnectionException::class,
            "Could not connect to the LDAP server. Check the address, port, and TLS settings."
        ],
        "ldap record exception" => [
            LdapRecordException::class,
            "Could not read the LDAP directory or detect its type."
        ],
        "unexpected throwable" => [RuntimeException::class, "Could not verify the LDAP directory."]
    ]);
});

describe("setup form third page", function () {
    it("shows the review details page without javascript errors", function () {
        fillSetupFormLastPage()
            ->press('button[data-pest="setup-next"]')
            ->assertSee("Review & confirm")
            ->assertSee("testuser@example.com")
            ->assertSee("127.0.0.1")
            ->assertNoJavaScriptErrors();
    });

    it("allows me to submit the form from the third page and have the relevant database entries created", function () {
        DomainController::truncate();
        fillSetupFormLastPage()
            ->press('button[data-pest="setup-next"]')
            ->press('button[data-pest="setup-complete"]')
            ->assertRoute("verification.notice")
            ->assertNoJavaScriptErrors();

        $this->assertDatabaseHas("users", [
            "name" => "testuser",
            "email" => "testuser@example.com"
        ]);
        $this->assertDatabaseHas("domain_controllers", [
            "domain_name" => "DC=test,DC=local",
            "ip_address" => "127.0.0.1",
            "port" => 1389,
            "directory_type" => "openldap"
        ]);

        expect(User::where("email", "testuser@example.com")->first()->hasRole("admin"))
            ->toBeTrue()
            ->and(DomainController::count())
            ->toBe(1)
            ->and((int) Meta::get("setup_complete"))
            ->toBe(1);
    });
});
