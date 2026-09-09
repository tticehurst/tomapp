<?php

namespace App\Console\Commands;

use App\Support\LdapConnectionManager;
use Illuminate\Console\Command;

class CheckLdapConnection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tomapp:check-connection';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test connectivity to the configured LDAP domain controller and cache the result.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $result = LdapConnectionManager::checkConnection();

        if ($result['connected']) {
            $this->info('LDAP connection OK ('.$result['checked_at'].')');

            return self::SUCCESS;
        }

        $this->error('LDAP connection FAILED: '.$result['error']);

        return self::FAILURE;
    }
}
