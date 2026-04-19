<?php

namespace Tests;

use App\Models\DomainController;
use App\Models\Meta;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use LdapRecord\Connection;
use LdapRecord\Container;

abstract class TestCase extends BaseTestCase
{
    protected Connection $ldapConnection;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        Cache::put('setup_complete', true);
        Meta::set('setup_complete', true);

        $this->setupLdapConnection();

        DomainController::create([
            'domain_name' => 'dc=test,dc=local',
            'ip_address' => '127.0.0.1',
            'username' => 'cn=administrator,dc=test,dc=local',
            'password' => 'Passw0rd',
            'port' => 3389,
            'skip_certificate_verification' => true,
            'use_tls' => false,
            'use_ssl' => false,
        ]);

    }

    protected function setupLdapConnection(): void
    {
        $this->ldapConnection = new Connection([
            'hosts' => ['127.0.0.1'],
            'port' => 3389,
            'base_dn' => 'dc=test,dc=local',
            'username' => 'cn=administrator,dc=test,dc=local',
            'password' => 'Passw0rd',
            'use_tls' => false,
            'use_ssl' => false,
            'options' => [
                LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER,
            ],
        ]);

        $this->ldapConnection->connect();

        Container::flush();
        Container::addConnection($this->ldapConnection, 'default');
        Container::setDefaultConnection('default');
    }

    protected function tearDown(): void
    {
        Container::flush();

        parent::tearDown();
    }
}
