<?php

namespace Tests\Feature;

use App\Models\DomainController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CheckLdapConnectionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reports_a_successful_ldap_connection(): void
    {
        Cache::forget('ldap_connection_status');

        $this->artisan('tomapp:check-connection')
            ->expectsOutputToContain('LDAP connection OK (')
            ->assertSuccessful();
    }

    public function test_it_reports_a_failed_ldap_connection_when_no_domain_controller_exists(): void
    {
        DomainController::query()->delete();

        Cache::forget('ldap_connection_status');

        $this->artisan('tomapp:check-connection')
            ->expectsOutputToContain(
                'LDAP connection FAILED: No domain controller configured.'
            )
            ->assertExitCode(1);
    }
}
