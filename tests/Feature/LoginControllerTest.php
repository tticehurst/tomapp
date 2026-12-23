<?php

namespace Tests\Feature;

use App\Ldap\LdapUser;
use App\Models\Setting;
use App\Models\User;
use Database\Factories\UserFactory;
use LdapRecord\Auth\BindException;
use LdapRecord\Container;
use LdapRecord\Laravel\Auth\NoDatabaseUserProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_get_login_page(): void
    {
        $response = $this->get("/login");

        $response->assertStatus(200);
    }

    public function test_post_login_page_correct_credentials(): void
    {
        $user = User::factory()->create([
            "password" => bcrypt("password")
        ]);

        $response = $this->post("/login", [
            "email" => $user->email,
            "password" => "password",
            "auth_type" => "local"
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertArrayHasKey("success", session()->all());
        $this->assertNotNull($user->fresh()->logged_in_at);
        $this->assertDatabaseHas("logs", [
            "actor_id" => $user->id,
            "action" => "login"
        ]);
        $response->assertRedirect("/");
    }

    public function test_local_login_with_two_factor_enabled_requires_and_completes_challenge(): void
    {
        $user = User::factory()->twoFactorEnabled()->create();

        $this->assertTrue($user->hasEnabledTwoFactorAuthentication());

        $response = $this->post("/login", [
            "email" => $user->email,
            "password" => "password",
            "auth_type" => "local"
        ]);

        $response->assertRedirectToRoute("two-factor.login");
        $this->assertGuest();
        $this->assertSame($user->id, session("login.id"));

        $this->get(route("two-factor.login"))->assertOk()->assertSee("Authenticator code")->assertSee("Recovery code");

        $response = $this->post(route("two-factor.login.store"), [
            "recovery_code" => UserFactory::TWO_FACTOR_RECOVERY_CODE
        ]);

        $response->assertRedirect("/");
        $response->assertSessionHas("success", "Welcome back " . $user->name . "!");
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->logged_in_at);
        $this->assertDatabaseHas("logs", [
            "actor_id" => $user->id,
            "action" => "login"
        ]);
        $this->assertNotContains(UserFactory::TWO_FACTOR_RECOVERY_CODE, $user->fresh()->recoveryCodes());
    }

    public function test_post_login_page_incorrect_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post("/login", [
            "email" => $user->email,
            "password" => "wrong-password",
            "auth_type" => "local"
        ]);

        $response->assertSessionHasErrors(["email" => __("auth.failed")]);
        $response->assertRedirectBackWithErrors(["email" => __("auth.failed")]);
    }

    public function test_post_login_page_incorrect_password_2fa_enabled(): void
    {
        $user = User::factory()->twoFactorEnabled()->create();

        $response = $this->post("/login", [
            "email" => $user->email,
            "password" => "wrong-password",
            "auth_type" => "local"
        ]);

        $response->assertSessionHasErrors(["email" => __("auth.failed")]);
        $response->assertRedirectBackWithErrors(["email" => __("auth.failed")]);
    }

    /** @return array<string, array{array<string, string|null>, array<int|string, string>}> */
    public static function invalidLoginPayloadProvider(): array
    {
        return [
            "no password" => [["password" => ""], ["password"]],
            "no email" => [["email" => ""], ["email"]],
            "no auth type" => [["auth_type" => null], ["auth_type" => "The auth type field is required."]],
            "invalid auth type" => [["auth_type" => "invalid"], ["auth_type" => "The selected auth type is invalid."]]
        ];
    }

    /** @param array<string, string|null> $overrides
     * @param  array<int|string, string>  $expectedErrors
     */
    #[DataProvider("invalidLoginPayloadProvider")]
    public function test_post_login_with_invalid_payload_returns_validation_errors(
        array $overrides,
        array $expectedErrors
    ): void {
        $user = User::factory()->create();

        $payload = array_merge(
            [
                "email" => $user->email,
                "password" => $user->password,
                "auth_type" => "local"
            ],
            $overrides
        );

        // A null override means the field is missing from the request entirely.
        $payload = array_filter($payload, fn($value) => $value !== null);

        $response = $this->post("/login", $payload);

        $this->assertGuest();
        $response->assertSessionHasErrors($expectedErrors);
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        $response = $this->post("/logout");

        $this->assertGuest();
        $response->assertRedirectToRoute("welcome");
        $response->assertSessionHas("success", "You have been logged out!");
    }

    // LDAP

    public function test_navbar_shows_ldap_badge_for_ldap_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            "ldap" => true
        ]);

        $response = $this->actingAs($user)->get("/");

        $response->assertOk();
        $response->assertSee("LDAP");
    }

    public function test_navbar_does_not_show_ldap_badge_for_local_user(): void
    {
        /** @var User $user */
        $user = User::factory()->create([
            "ldap" => false
        ]);

        $response = $this->actingAs($user)->get("/");

        $response->assertOk();
        $response->assertDontSee("LDAP");
    }

    // LDAP login tests

    public function test_successful_ldap_login(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), "LDAP connection should be established");

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $response->assertRedirectToRoute("welcome");
        $response->assertSessionHas("success");
        $this->assertDatabaseHas("users", [
            "name" => "testuser",
            "email" => "testuser@test.local",
            "ldap" => true
        ]);
    }

    public function test_ldap_login_with_two_factor_enabled_requires_challenge(): void
    {
        $user = User::factory()
            ->twoFactorEnabled()
            ->create([
                "email" => "testuser@test.local",
                "ldap" => true
            ]);
        $this->mockLdapUser($user->email, "ldap-two-factor-user");

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $response->assertRedirectToRoute("two-factor.login");
        $this->assertGuest();
        $this->assertSame($user->id, session("login.id"));
    }

    public function test_failed_ldap_login_incorrect_credentials(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), "LDAP connection should be established");

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "WrongPassword",
            "auth_type" => "ldap"
        ]);

        $response->assertSessionHasErrors(["username" => __("auth.failed")]);
    }

    public function test_failed_ldap_login_correct_credentials_no_email(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), "LDAP connection should be established");

        $response = $this->post("/login", [
            "username" => "testuser_no_email",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $response->assertSessionHasErrors([
            "username" => "Your LDAP account does not have an email address configured."
        ]);
    }

    public function test_ldap_login_when_local_user_with_email_exists(): void
    {
        $this->assertTrue(Container::getDefaultConnection()->isConnected(), "LDAP connection should be established");

        User::factory()->create([
            "email" => "testuser@test.local"
        ]);

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $response->assertSessionHasErrors([
            "username" => "An account with this email already exists. Please use local authentication."
        ]);
    }

    public function test_ldap_login_with_bind_exception(): void
    {
        $mockProvider = $this->createStub(NoDatabaseUserProvider::class);
        $mockProvider->method("retrieveByCredentials")->willThrowException(new BindException());

        $this->app["auth"]->provider("ldap", fn() => $mockProvider);

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $response->assertSessionHasErrors([
            "username" => "LDAP authentication failed. Please check your bind."
        ]);
    }

    public function test_local_login_when_local_auth_disabled_is_denied(): void
    {
        Setting::set("local_auth_enabled", false);

        $localUser = User::factory()->create([
            "password" => bcrypt("password")
        ]);

        $response = $this->post("/login", [
            "email" => $localUser->email,
            "password" => "password",
            "auth_type" => "local"
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors();
        $this->assertEquals("Local authentication is currently disabled.", session("errors")->first());
    }

    private function mockLdapUser(string $email, ?string $identifier, string $name = "testuser"): void
    {
        $ldapUser = $this->createStub(LdapUser::class);
        $ldapUser->method("getFirstAttribute")->willReturnMap([["mail", $email]]);
        $ldapUser->method("getName")->willReturn($name);
        $ldapUser->method("getStableIdentifier")->willReturn($identifier);

        $provider = $this->createStub(NoDatabaseUserProvider::class);
        $provider->method("retrieveByCredentials")->willReturn($ldapUser);
        $provider->method("validateCredentials")->willReturn(true);

        $this->app["auth"]->provider("ldap", fn() => $provider);
    }

    public function test_ldap_login_matches_existing_user_by_ldap_identifier(): void
    {
        $existing = User::factory()->create([
            "email" => "old@test.local",
            "ldap" => true,
            "ldap_identifier" => "guid-123"
        ]);

        $this->mockLdapUser("new@test.local", "guid-123");

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $response->assertSessionHas("success");
        $this->assertAuthenticatedAs($existing->fresh());
        $this->assertDatabaseHas("users", ["id" => $existing->id, "email" => "new@test.local"]);
        $this->assertDatabaseCount("users", 1);
    }

    public function test_ldap_login_rejected_when_identifier_matches_non_ldap_user(): void
    {
        User::factory()->create([
            "email" => "other@test.local",
            "ldap" => false,
            "ldap_identifier" => "guid-123"
        ]);

        $this->mockLdapUser("testuser@test.local", "guid-123");

        $response = $this->post("/login", [
            "username" => "testuser",
            "password" => "Passw0rd",
            "auth_type" => "ldap"
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            "username" => "An account with this email already exists. Please use local authentication."
        ]);
    }
}
