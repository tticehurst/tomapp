<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    /** @return array<string, array{string}> */
    public static function tableProvider(): array
    {
        return [
            "users" => ["users"],
            "logs" => ["logs"],
            "metas" => ["metas"],
            "rooms" => ["rooms"],
            "room_managers" => ["room_managers"],
            "domain_controllers" => ["domain_controllers"]
        ];
    }

    /** @return array<string, array{string, list<string>}> */
    public static function tableColumnsProvider(): array
    {
        return [
            "users" => [
                "users",
                [
                    "id",
                    "name",
                    "email",
                    "email_verified_at",
                    "password",
                    "remember_token",
                    "created_at",
                    "updated_at",
                    "two_factor_confirmed_at",
                    "two_factor_recovery_codes",
                    "two_factor_secret",
                    // custom ones below
                    "profile_icon",
                    "logged_in_at",
                    "updated_by",
                    "ldap",
                    "ldap_identifier"
                ]
            ],
            "rooms" => [
                "rooms",
                [
                    "id",
                    "created_at",
                    "room_dn",
                    "room_name",
                    "room_description",
                    "room_active",
                    "updated_at",
                    "ldap_identifier"
                ]
            ],
            "room_managers" => [
                "room_managers",
                ["id", "created_at", "updated_at", "created_by", "room_id", "user_id"]
            ],
            "domain_controllers" => [
                "domain_controllers",
                [
                    "id",
                    "created_at",
                    "updated_at",
                    "domain_name",
                    "ip_address",
                    "username",
                    "password",
                    "updated_by",
                    "port",
                    "skip_certificate_verification",
                    "use_starttls",
                    "use_tls",
                    "directory_type"
                ]
            ],
            "logs" => [
                "logs",
                [
                    "id",
                    "created_at",
                    "updated_at",
                    "log_content",
                    "actor_id",
                    "target_room_id",
                    "target_user_id",
                    "action",
                    "ldap",
                    "ip_address"
                ]
            ],
            "metas" => ["metas", ["key", "value"]]
        ];
    }

    #[DataProvider("tableProvider")]
    public function test_table_exists(string $table): void
    {
        $this->assertTrue(Schema::hasTable($table));
    }

    /** @param list<string> $expectedColumns */
    #[DataProvider("tableColumnsProvider")]
    public function test_table_has_correct_columns(string $table, array $expectedColumns): void
    {
        // Get the actual columns from the database
        $actualColumns = Schema::getColumnListing($table);

        // Sort both so the order doesn't cause a false failure
        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals($expectedColumns, $actualColumns);
    }
}
