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
        $this->assertTrue(Schema::hasColumns('users', [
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
        ]));
    }

    public function test_access_level_table_hsa_correct_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('access_levels', [
            'id',
            'created_at',
            'updated_at',
            // custom ones below
            'access_inventory',
            'access_admin',
            'access_tickets',
            'access_users',
            'user_id',
        ]));
    }
}
