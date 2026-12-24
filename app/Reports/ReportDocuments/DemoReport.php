<?php

namespace App\Reports\ReportDocuments;

use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportDocument;

class DemoReport implements Report
{
    public function build(User $user): ReportDocument
    {
        $roles = $user->getRoleNames()->sort()->values();
        $direct = $user->getDirectPermissions()->pluck("name");
        $viaRoles = $user->getPermissionsViaRoles()->pluck("name");
        $all = $user->getAllPermissions()->pluck("name")->sort()->values();

        // Show both sources when a permission is granted directly and through at least one role.
        $rows = $all->map(
            fn(string $name) => [
                $name,
                match (true) {
                    $direct->contains($name) && $viaRoles->contains($name) => "Direct + role",
                    $direct->contains($name) => "Direct",
                    default => "Via role"
                }
            ]
        );

        return ReportDocument::make("Demo Report")
            ->keyValue("User", [
                "Name" => $user->name,
                "Email" => $user->email
            ])
            ->list("Roles", $roles)
            ->table(
                "Permissions ({$all->count()})",
                [["Permission", 65], ["Granted", 35]],
                $rows,
                "No permissions assigned."
            );
    }
}
