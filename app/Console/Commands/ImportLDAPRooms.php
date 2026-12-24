<?php

namespace App\Console\Commands;

use App\Services\ImportLDAPRoomsService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature("tomapp:import-ldap-rooms")]
#[Description("Imports rooms from ldap into DB")]
class ImportLDAPRooms extends Command
{
    public function handle(ImportLDAPRoomsService $importLDAPRooms): int
    {
        $result = $importLDAPRooms->import();

        if (!$result["success"]) {
            $this->error($result["message"]);

            return self::FAILURE;
        }

        $this->info($result["message"]);

        // The empty-directory result has no row details, while populated imports report each count.
        if (isset($result["imported"]) && isset($result["imported_string"])) {
            $this->info("Imported:\n\n{$result["imported_string"]}\nTotal: {$result["imported"]}");
            $this->info("Skipped: {$result["skipped"]}");
            $this->info("Updated: {$result["updated"]}");
        }

        return self::SUCCESS;
    }
}
