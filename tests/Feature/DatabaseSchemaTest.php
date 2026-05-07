<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_users_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
    }

    public function test_access_level_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('access_levels'));
    }

    public function test_logs_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('logs'));
    }

    public function test_metas_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('metas'));
    }

    public function test_rooms_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('rooms'));
    }

    public function test_room_managers_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('room_managers'));
    }

    public function test_domain_controllers_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('domain_controllers'));
    }

    public function test_users_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id',
            'name',
            'email',
            'email_verified_at',
            'password',
            'remember_token',
            'created_at',
            'updated_at',
            // custom ones below
            'profile_icon',
            'logged_in_at',
            'updated_by',
            'ldap',
        ];

        // Get the actual columns from the database
        $actualColumns = Schema::getColumnListing('users');

        // Sort both so the order doesn't cause a false failure
        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns
        );
    }

    public function test_access_level_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id', // Don't forget your primary key!
            'created_at',
            'updated_at',
            'access_inventory',
            'access_admin',
            'access_tickets',
            'user_id',
        ];

        // Get the actual columns from the database
        $actualColumns = Schema::getColumnListing('access_levels');

        // Sort both so the order doesn't cause a false failure
        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns);
    }

    public function test_rooms_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id',
            'created_at',
            'updated_at',
            'created_by',
            'room_name',
            'room_description',
            'room_active',
        ];

        $actualColumns = Schema::getColumnListing('rooms');

        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns
        );
    }

    public function test_room_managers_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id',
            'created_at',
            'updated_at',
            'created_by',
            'room_id',
            'user_id',
        ];

        $actualColumns = Schema::getColumnListing('room_managers');

        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns
        );
    }

    public function test_domain_controllers_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id',
            'created_at',
            'updated_at',
            'domain_name',
            'ip_address',
            'username',
            'password',
            'updated_by',
            'port',
            'skip_certificate_verification',
            'use_starttls',
            'use_tls',
            'directory_type',
        ];

        $actualColumns = Schema::getColumnListing('domain_controllers');

        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns
        );
    }

    public function test_logs_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'id',
            'created_at',
            'updated_at',
            'log_content',
            'actor_id',
            'target_room_id',
            'target_user_id',
            'action',
            'ldap',
            'ip_address',
        ];

        $actualColumns = Schema::getColumnListing('logs');

        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns
        );
    }

    public function test_metas_table_has_correct_columns(): void
    {
        $expectedColumns = [
            'key',
            'value',
        ];

        $actualColumns = Schema::getColumnListing('metas');

        sort($expectedColumns);
        sort($actualColumns);

        $this->assertEquals(
            $expectedColumns,
            $actualColumns
        );
    }
}
