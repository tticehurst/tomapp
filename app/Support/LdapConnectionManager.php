<?php

namespace App\Support;

use App\Models\DomainController;
use Illuminate\Support\Facades\Session;
use LdapRecord\Connection;
use LdapRecord\Container;

class LdapConnectionManager
{
    public static function registerFromDatabase(): void
    {
        $dc = DomainController::first();
        $connection = new Connection([
            'hosts' => [$dc->ip_address],
            'port' => $dc->port,
            'base_dn' => $dc->domain_name,
            'username' => $dc->username,
            'password' => $dc->password,
            'use_starttls' => $dc->use_starttls, // starttls
            'use_tls' => $dc->use_tls, // ldaps
            'options' => $dc->skip_certificate_verification ? [
                LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER,
            ] : [],
        ]);

        Container::addConnection($connection, $dc->domain_name);
        Container::setDefaultConnection($dc->domain_name);

        try {
            $connection->connect();

            Session::forget('ldap_connection_error');
        } catch (\Exception $e) {
            Session::put('ldap_connection_error', 'Could not connect to LDAP Server '.$dc->ip_address.'!');
        }
    }

    public static function registerAndConnectFromDatabase(): void
    {
        static::registerFromDatabase();
        Container::getDefaultConnection()->connect();
    }
}
