<?php

namespace App\Helpers;

use App\Models\DomainController;
use LdapRecord\Connection;

class newLdapConnection
{
    public function __construct() {}

    public static function connect(): Connection
    {
        $dc = DomainController::first();
        if (! $dc) {
            throw new \Exception('No Domain Controller found in the database.');
        }

        return new Connection([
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
    }
}
