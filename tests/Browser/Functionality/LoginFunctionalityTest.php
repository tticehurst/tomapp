<?php

namespace Tests\Browser;

use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Auth;
use LdapRecord\Auth\BindException;
use Mockery;
use Pest\Browser\Api\Webpage;
use Tests\TestCase;

const LOGIN_SUBMIT = '[data-pest="login-submit"]';
const AUTH_TYPE = '[data-pest="auth_type"]';

/** @return Webpage */
function loginLocal(string $email, string $password)
{
    return visit("/login")
        ->fill("email", $email)
        ->fill("password", $password)
        ->click(LOGIN_SUBMIT);
}
/** @return Webpage */
function loginLdap(string $username, string $password)
{
    return visit("/login")
        ->check(AUTH_TYPE)
        ->fill("username", $username)
        ->fill("password", $password)
        ->click(LOGIN_SUBMIT);
}

describe("local login", function () {
    it("shows an error for invalid credentials", function () {
        loginLocal("invaliduser@invaliddomain.com", "invalidpassword")
            ->assertSee("These credentials do not match our records.")
            ->assertNoJavaScriptErrors();
    });

    it("logs in with a valid user", function () {
        User::factory()->create([
            "name" => "testuser",
            "email" => "testuser@example.com",
            "password" => bcrypt("password")
        ]);

        loginLocal("testuser@example.com", "password")->assertSee("Welcome back testuser!")->assertNoJavaScriptErrors();
    });

    it("shows error when local auth is disabled", function () {
        User::factory()->create([
            "email" => "testuser@test.local",
            "password" => bcrypt("password")
        ]);

        Setting::set("local_auth_enabled", true);

        $page = visit("/login")->fill("email", "testuser@test.local")->fill("password", "password");

        Setting::set("local_auth_enabled", false);

        $page
            ->click(LOGIN_SUBMIT)
            ->assertSee("Local authentication is currently disabled.")
            ->assertNoJavaScriptErrors();
    });
});

function ldapIdentifierFor(string $username): string
{
    $attr = DomainController::first()->directory_type === "activedirectory" ? "samaccountname" : "uid";

    $user = LdapUser::findByOrFail($attr, $username);

    if (!($user instanceof LdapUser)) {
        throw new \LogicException("Expected an LDAP user.");
    }

    $identifier = $user->getStableIdentifier();

    if ($identifier === null) {
        throw new \LogicException("LDAP user has no stable identifier.");
    }

    return $identifier;
}

describe("ldap login", function () {
    it("shows an error for invalid credentials", function () {
        loginLdap("invaliduser", "invalidpassword")
            ->assertSee("These credentials do not match our records.")
            ->assertNoJavaScriptErrors();
    });

    it("logs in with a valid user", function () {
        loginLdap("testuser", "Passw0rd")->assertSee("Welcome back testuser!")->assertNoJavaScriptErrors();
    });

    it("rejects a user outside the tomapp users group", function () {
        loginLdap("not in login group", "Passw0rd")
            ->assertSee("Your account is not a member of the tomapp users group.")
            ->assertNoJavaScriptErrors();
    });

    it("shows ldap badge next to username in navbar", function () {
        loginLdap("testuser", "Passw0rd")
            ->assertSeeIn('[data-pest="username-navbar"]', "testuser")
            ->assertSeeIn('[data-pest="ldap-badge"]', "LDAP")
            ->assertNoJavaScriptErrors();
    });

    it("denies logon of ldap user with no email attribute", function () {
        loginLdap("testuser_no_email", "Passw0rd")->assertSee(
            "Your LDAP account does not have an email address configured."
        );
    });

    it("denies logon of ldap user with email attribute that matches a local user", function () {
        User::factory()->create(["email" => "testuser@test.local", "ldap" => false]);
        loginLdap("testuser", "Passw0rd")->assertSee(
            "An account with this email already exists. Please use local authentication."
        );
    });

    it("denies logon when the ldap identifier belongs to a local user with a different email", function () {
        // A matching LDAP identifier must not silently convert a local account, even if its email differs.
        $local = User::factory()->create([
            "email" => "different.email@example.com",
            "ldap" => false,
            "ldap_identifier" => ldapIdentifierFor("testuser")
        ]);

        loginLdap("testuser", "Passw0rd")
            ->assertSee("An account with this email already exists. Please use local authentication.")
            ->assertNoJavaScriptErrors();

        expect($local->fresh()->ldap)->toBe(0);
    });

    it("matches a returning ldap user by identifier and updates their email", function () {
        $identifier = ldapIdentifierFor("testuser");

        $existing = User::factory()->create([
            "name" => "old name",
            "email" => "old.address@example.com",
            "ldap" => true,
            "ldap_identifier" => $identifier
        ]);

        loginLdap("testuser", "Passw0rd")->assertSee("Welcome back testuser!")->assertNoJavaScriptErrors();

        expect(User::where("ldap_identifier", $identifier)->count())
            ->toBe(1)
            ->and($existing->fresh()->email)
            ->toBe("testuser@test.local");
    });

    it("shows an error when ldap throws a bind exception", function () {
        DomainController::firstOrCreate([], ["directory_type" => "activedirectory"]);

        $provider = Mockery::mock(UserProvider::class);
        $provider->shouldReceive("retrieveByCredentials")->once()->andThrow(new BindException("LDAP bind failed"));

        Auth::provider("ldap", fn() => $provider);

        $this->from("/login")
            ->post("/login", [
                "auth_type" => "ldap",
                "username" => "testuser",
                "password" => "Passw0rd"
            ])
            ->assertRedirect("/login")
            ->assertSessionHasErrors([
                "username" => "LDAP authentication failed. Please check your bind."
            ]);
    });
});

describe("unverified user", function () {
    beforeEach(function () {
        /** @var TestCase&object{unverified: User} $this */
        $this->unverified = User::factory()
            ->unverified()
            ->create([
                "password" => bcrypt("Passw0rd")
            ]);
    });

    it("sees the verification page after logging in", function () {
        loginLocal($this->unverified->email, "Passw0rd")
            ->assertSee("Verify your email address")
            ->assertNoJavaScriptErrors();
    });

    it("is redirected to verification when going elsewhere", function () {
        $this->actingAs($this->unverified);

        visit("/")
            ->assertRoute("verification.notice")
            ->assertSee("Verify your email address")
            ->assertNoJavaScriptErrors();
    });
});

describe("logout", function () {
    it("logs out a user", function () {
        $user = User::factory()->create();

        $this->actingAs($user);

        visit("/")
            ->click('[data-pest="logout-navbar"]')
            ->assertRoute("login")
            ->assertSee("Sign in")
            ->assertNotPresent('[data-pest="username-navbar"]')
            ->assertNoJavaScriptErrors();
    });
});
