<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

use function count;

#[Signature("tomapp:sync-permissions-and-roles {--no-prune : Keep roles/permissions not defined in config}")]
#[
    Description(
        "Idempotently sync roles and permissions from config/permissions.php, deleting any that are no longer defined"
    )
]
class SyncPermissionsAndRoles extends Command
{
    public function handle(): int
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $roles = config("permissions.roles", []);

        /** @var array<int, string> $configured */
        $configured = config("permissions.permissions", []);

        /** @var array<string, array<int, string>> $roles */
        // (only needed if $roles isn't already typed where it's defined)

        $allPermissions = collect($configured)
            ->merge(collect($roles)->flatten())
            ->reject(fn(string $name): bool => $name === "*")
            ->unique()
            ->values();

        if ($allPermissions->isEmpty()) {
            $this->error("No permissions found in config/permissions.php. Is the config cached?");

            return self::FAILURE;
        }

        if (empty($roles)) {
            $this->error("No roles found in config/permissions.php. Refusing to continue.");

            return self::FAILURE;
        }

        DB::transaction(function () use ($roles, $allPermissions) {
            // Keep creation, role assignment, and optional pruning atomic so a failed sync cannot leave a partial ACL.
            foreach ($allPermissions as $name) {
                Permission::findOrCreate($name);
            }

            foreach ($roles as $roleName => $permissions) {
                $role = Role::findOrCreate($roleName);

                $role->syncPermissions($permissions === ["*"] ? $allPermissions->all() : $permissions);
            }

            if (!$this->option("no-prune")) {
                // Spatie detaches users/permissions via the pivot tables on delete
                Permission::whereNotIn("name", $allPermissions)->get()->each->delete();
                Role::whereNotIn("name", array_keys($roles))->get()->each->delete();
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("Synced {$allPermissions->count()} permissions and " . count($roles) . " roles.");

        return self::SUCCESS;
    }
}
