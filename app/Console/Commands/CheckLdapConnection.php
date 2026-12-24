<?php

namespace App\Console\Commands;

use App\Support\LdapConnectionManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature("tomapp:check-connection")]
#[Description("Test connectivity to the configured LDAP domain controller and cache the result.")]
class CheckLdapConnection extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Use the live check here so operators can test the directory rather than only read cached status.
        $result = LdapConnectionManager::checkConnection();

        if ($result["connected"]) {
            $this->info("LDAP connection OK ({$result["checked_at"]})");

            return self::SUCCESS;
        }

        $this->error("LDAP connection FAILED: {$result["error"]}");

        return self::FAILURE;
    }
}
