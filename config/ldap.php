<?php

use App\Models\DomainController;

return [

    /*
    |--------------------------------------------------------------------------
    | Default LDAP Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the LDAP connections below you wish
    | to use as your default connection for all LDAP operations. Of
    | course you may add as many connections you'd like below.
    |
    */

    'default' => env('LDAP_CONNECTION', 'default'),

    /*
    |--------------------------------------------------------------------------
    | LDAP Connections
    |--------------------------------------------------------------------------
    |
    | Below you may configure each LDAP connection your application requires
    | access to. Be sure to include a valid base DN - otherwise you may
    | not receive any results when performing LDAP search operations.
    |
    */
    $firstDc = DomainController::first(),
    'connections' => [

        'default' => [
            'hosts' => $firstDc->ip_address,
            'username' => $firstDc->username,
            'password' => $firstDc->password,
            'port' => $firstDc->port,
            'base_dn' => $firstDc->domain_name,
            'timeout' => 10,
            'use_ssl' => $firstDc->use_ssl,
            'use_tls' => $firstDc->use_tls,
            'use_sasl' => false,
            'options' => [
                LDAP_OPT_X_TLS_REQUIRE_CERT => $firstDc->skip_certificate_verification ? LDAP_OPT_X_TLS_NEVER : LDAP_OPT_X_TLS_HARD,
            ],
            'sasl_options' => [
                // 'mech' => 'GSSAPI',
            ],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | LDAP Logging
    |--------------------------------------------------------------------------
    |
    | When LDAP logging is enabled, all LDAP search and authentication
    | operations are logged using the default application logging
    | driver. This can assist in debugging issues and more.
    |
    */

    'logging' => [
        'enabled' => env('LDAP_LOGGING', true),
        'channel' => env('LOG_CHANNEL', 'stack'),
        'level' => env('LOG_LEVEL', 'info'),
    ],

    /*
    |--------------------------------------------------------------------------
    | LDAP Cache
    |--------------------------------------------------------------------------
    |
    | LDAP caching enables the ability of caching search results using the
    | query builder. This is great for running expensive operations that
    | may take many seconds to complete, such as a pagination request.
    |
    */

    'cache' => [
        'enabled' => env('LDAP_CACHE', true),
        'driver' => env('CACHE_DRIVER', 'file'),
    ],

];
