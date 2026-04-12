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

    // TODO - update for rooms table
    // TODO - update for room managers table
    // TODO - update with logs table
    // TODO - update with tickets table

}
