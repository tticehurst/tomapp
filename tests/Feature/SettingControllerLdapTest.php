<?php

namespace Tests\Feature;

use App\Http\Controllers\SettingControllerLdap;
use App\Models\DomainController;
use App\Models\SettingCategory;
use App\Models\User;
use App\Services\LdapConnectionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use LdapRecord\Auth\BindException;
use LdapRecord\Connection;
use LdapRecord\ConnectionException;
use LdapRecord\LdapRecordException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SettingControllerLdapTest extends TestCase
{
    public function test_it_displays_the_ldap_category_and_domain_controller(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $this->actingAs($user)
            ->get(route("settings.ldap"))
            ->assertOk()
            ->assertViewIs("settings.category.ldap")
            ->assertViewHas(
                "category",
                fn(SettingCategory $category): bool => $category->slug === "ldap" &&
                    $category->relationLoaded("settings")
            )
            ->assertViewHas(
                "ldapSettings",
                fn(DomainController $domainController): bool => $domainController->is(DomainController::firstOrFail())
            );
    }

    public function test_it_returns_not_found_when_the_ldap_category_is_missing(): void
    {
        SettingCategory::query()->where("slug", "ldap")->delete();

        $this->expectException(ModelNotFoundException::class);

        app(SettingControllerLdap::class)->index(Request::create(route("settings.ldap"), "GET"));
    }

    public function test_it_returns_not_found_when_the_domain_controller_is_missing(): void
    {
        DomainController::query()->delete();

        $this->expectException(ModelNotFoundException::class);

        app(SettingControllerLdap::class)->index(Request::create(route("settings.ldap"), "GET"));
    }

    /**
     * @return array<string, array{string, mixed}>
     */
    public static function invalidUpdatePayloadProvider(): array
    {
        return [
            "ip address is required" => ["ip_address", null],
            "ip address must be a string" => ["ip_address", ["127.0.0.1"]],
            "ip address cannot exceed 255 characters" => ["ip_address", str_repeat("a", 256)],
            "port is required" => ["port", null],
            "port must be an integer" => ["port", "not-a-port"],
            "port must be at least 1" => ["port", 0],
            "port cannot exceed 65535" => ["port", 65536],
            "domain name is required" => ["domain_name", null],
            "domain name must be a string" => ["domain_name", ["dc=test,dc=local"]],
            "domain name cannot exceed 255 characters" => ["domain_name", str_repeat("a", 256)],
            "username is required" => ["username", null],
            "username must be a string" => ["username", ["administrator"]],
            "username cannot exceed 255 characters" => ["username", str_repeat("a", 256)],
            "password must be a string when provided" => ["ldap_password", ["password"]],
            "password cannot exceed 255 characters" => ["ldap_password", str_repeat("a", 256)],
            "use_tls must be boolean" => ["use_tls", "invalid"],
            "use_starttls must be boolean" => ["use_starttls", "invalid"],
            "skip_certificate_verification must be boolean" => ["skip_certificate_verification", "invalid"]
        ];
    }

    #[DataProvider("invalidUpdatePayloadProvider")]
    public function test_update_validates_connection_fields(string $field, mixed $invalidValue): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $payload = [
            "ip_address" => "127.0.0.1",
            "port" => 1389,
            "domain_name" => "dc=test,dc=local",
            "username" => "cn=administrator,dc=test,dc=local",
            "ldap_password" => "Passw0rd",
            "use_tls" => true
        ];
        $payload[$field] = $invalidValue;

        $this->actingAs($user)
            ->from(route("settings.ldap"))
            ->patch(route("settings.ldap.update"), $payload)
            ->assertSessionHasErrors([$field]);
    }

    public function test_it_returns_error_to_user_if_neither_starttls_or_tls_is_selected(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $payload = [
            "ip_address" => "127.0.0.1",
            "port" => 1389,
            "domain_name" => "dc=test,dc=local",
            "username" => "cn=administrator,dc=test,dc=local",
            "ldap_password" => "Passw0rd",
            "use_tls" => false,
            "use_starttls" => false
        ];

        $this->actingAs($user)
            ->from(route("settings.ldap"))
            ->patch(route("settings.ldap.update"), $payload)
            ->assertSessionHasErrors(["use_tls"]);
    }

    public function test_it_returns_error_to_user_if_both_starttls_and_tls_are_selected(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $payload = [
            "ip_address" => "127.0.0.1",
            "port" => 1389,
            "domain_name" => "dc=test,dc=local",
            "username" => "cn=administrator,dc=test,dc=local",
            "ldap_password" => "Passw0rd",
            "use_tls" => true,
            "use_starttls" => true
        ];

        $this->actingAs($user)
            ->from(route("settings.ldap"))
            ->patch(route("settings.ldap.update"), $payload)
            ->assertSessionHasErrors([
                "use_tls" => "Choose either LDAPS or StartTLS, not both."
            ]);
    }

    public function test_it_uses_the_saved_password_to_connect_and_read_the_base_dn(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $this->actingAs($user)
            ->patch(route("settings.ldap.update"), [
                "ip_address" => "127.0.0.1",
                "port" => 1636,
                "domain_name" => "dc=test,dc=local",
                "username" => "cn=administrator,dc=test,dc=local",
                "use_tls" => true,
                "skip_certificate_verification" => true
            ])
            ->assertRedirectToRoute("settings.ldap")
            ->assertSessionHas("success", "LDAP settings updated.");

        $this->assertSame("Passw0rd", DomainController::firstOrFail()->password);
        $this->assertSame("openldap", DomainController::firstOrFail()->directory_type);
    }

    public function test_it_raises_an_error_if_base_dn_cannot_be_found(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $this->actingAs($user)
            ->from(route("settings.ldap"))
            ->patch(route("settings.ldap.update"), [
                "ip_address" => "127.0.0.1",
                "port" => 1636,
                "domain_name" => "dc=missing,dc=local",
                "username" => "cn=administrator,dc=test,dc=local",
                "use_tls" => true,
                "skip_certificate_verification" => true
            ])
            ->assertSessionHasErrors([
                "domain_name" => "Could not read users from the LDAP directory. Check the domain and directory type."
            ]);
    }

    public function test_it_refreshes_ldap_users_if_domain_name_changes(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);
        $staleLdapUser = User::factory()->create([
            "ldap" => true,
            "email" => "stale@example.test"
        ]);
        $currentLdapUser = User::factory()->create([
            "ldap" => true,
            "email" => "testuser@test.local"
        ]);

        $this->actingAs($user)
            ->patch(route("settings.ldap.update"), [
                "ip_address" => "127.0.0.1",
                "port" => 1636,
                "domain_name" => "ou=users,dc=test,dc=local",
                "username" => "cn=administrator,dc=test,dc=local",
                "use_tls" => true,
                "skip_certificate_verification" => true
            ])
            ->assertRedirectToRoute("settings.ldap")
            ->assertSessionHas("success", "LDAP settings updated.");

        $this->assertDatabaseMissing("users", ["id" => $staleLdapUser->id]);
        $this->assertDatabaseHas("users", ["id" => $currentLdapUser->id]);
        $this->assertSame("ou=users,dc=test,dc=local", DomainController::firstOrFail()->domain_name);
    }

    /**
     * @return array<string, array{class-string<\Throwable>, string, string}>
     */
    public static function ldapUpdateExceptionProvider(): array
    {
        return [
            "bind exception" => [
                BindException::class,
                "ldap_password",
                "LDAP bind failed. Check the username and password."
            ],
            "connection exception" => [
                ConnectionException::class,
                "ip_address",
                "Could not connect to the LDAP server. Check the address, port, and TLS settings."
            ],
            "LDAP record exception" => [
                LdapRecordException::class,
                "domain_name",
                "Could not read users from the LDAP directory. Check the domain and directory type."
            ],
            "other throwable" => [\RuntimeException::class, "domain_name", "Could not verify the LDAP directory type."]
        ];
    }

    #[DataProvider("ldapUpdateExceptionProvider")]
    public function test_it_maps_ldap_exceptions_to_field_errors(
        string $exceptionClass,
        string $field,
        string $message
    ): void {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);

        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive("connect")->once()->andThrow(new $exceptionClass());

        $ldap = Mockery::mock(LdapConnectionService::class);
        $ldap->shouldReceive("fromConfiguration")->once()->andReturn($connection);
        $this->instance(LdapConnectionService::class, $ldap);

        $this->actingAs($user)
            ->from(route("settings.ldap"))
            ->patch(route("settings.ldap.update"), [
                "ip_address" => "127.0.0.1",
                "port" => 1636,
                "domain_name" => "dc=test,dc=local",
                "username" => "cn=administrator,dc=test,dc=local",
                "ldap_password" => "Passw0rd",
                "use_tls" => true,
                "skip_certificate_verification" => true
            ])
            ->assertSessionHasErrors([$field => $message]);
    }

    public function test_domain_controller_password_updated_if_password_provided(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(["access:settings", "settings:ldap"]);
        $domainController = DomainController::firstOrFail();
        $domainController->password = "OldPassw0rd";
        $domainController->saveOrFail();

        $this->actingAs($user)
            ->patch(route("settings.ldap.update"), [
                "ip_address" => "127.0.0.1",
                "port" => 1636,
                "domain_name" => "dc=test,dc=local",
                "username" => "cn=administrator,dc=test,dc=local",
                "ldap_password" => "Passw0rd",
                "use_tls" => true,
                "skip_certificate_verification" => true
            ])
            ->assertRedirectToRoute("settings.ldap")
            ->assertSessionHas("success", "LDAP settings updated.");

        $this->assertNotSame("OldPassw0rd", DomainController::firstOrFail()->password);
        $this->assertSame("Passw0rd", DomainController::firstOrFail()->password);
    }
}
