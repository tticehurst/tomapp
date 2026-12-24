<?php

namespace Tests;

use App\Ldap\LdapUser;
use App\Models\DomainController;
use App\Models\Meta;
use App\Support\LdapConnectionManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use LdapRecord\Container;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Feature tests share the same configured application baseline instead of repeating setup per test.
        $this->withoutVite();

        Cache::put("setup_complete", true);
        Meta::set("setup_complete", true);

        LdapUser::clearBootedModels();

        DomainController::create([
            "domain_name" => "dc=test,dc=local",
            "ip_address" => "127.0.0.1",
            "username" => "cn=administrator,dc=test,dc=local",
            "password" => "Passw0rd",
            "port" => 1389,
            "skip_certificate_verification" => true,
            "use_tls" => false,
            "use_starttls" => false,
            "directory_type" => "openldap"
        ]);

        // Re-register connections from DB now that the DC record exists
        LdapConnectionManager::registerAndConnectFromDatabase();

        $this->artisan("tomapp:sync-permissions-and-roles")->assertSuccessful();
        $this->artisan("tomapp:import-ldap-rooms")->assertSuccessful();
    }

    protected function tearDown(): void
    {
        Container::flush();
        LdapUser::clearBootedModels();
        parent::tearDown();
    }
}
