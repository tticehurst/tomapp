<?php

namespace Tests\Feature;

use App\Console\Commands\SyncPermissionsAndRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\Console\Command\Command;
use Tests\TestCase;

class SyncPermissionsAndRolesCommandTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic feature test example.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('existing.permission');
        Role::findOrCreate('existing-role');
    }

    public function test_it_fails_when_no_permissions_are_defined_in_config(): void
    {
        config([
            'permissions.permissions' => [],
            'permissions.roles' => [],
        ]);

        $this->artisan('tomapp:sync-permissions-and-roles')
            ->expectsOutputToContain('No permissions found in config/permissions.php')
            ->assertExitCode(Command::FAILURE);

        // The guard must bail out before the transaction/prune runs.
        $this->assertDatabaseHas('permissions', ['name' => 'existing.permission']);
        $this->assertDatabaseHas('roles', ['name' => 'existing-role']);
    }

    public function test_it_fails_when_permissions_exist_but_no_roles_are_defined(): void
    {
        config([
            'permissions.permissions' => ['reports.view', 'reports.export'],
            'permissions.roles' => [],
        ]);

        $this->artisan('tomapp:sync-permissions-and-roles')
            ->expectsOutputToContain('No roles found in config/permissions.php. Refusing to continue.')
            ->assertExitCode(SyncPermissionsAndRoles::FAILURE);

        // Nothing created, nothing pruned.
        $this->assertDatabaseMissing('permissions', ['name' => 'reports.view']);
        $this->assertDatabaseHas('permissions', ['name' => 'existing.permission']);
        $this->assertDatabaseHas('roles', ['name' => 'existing-role']);
    }
}
