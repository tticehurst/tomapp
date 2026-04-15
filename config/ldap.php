<?php

return [
    'default' => env('LDAP_CONNECTION', 'default'),

    'connections' => [
        // Connections are registered dynamically in AppServiceProvider
        // from DomainController records. No static config needed here.
    ],

    'logging' => [
        'enabled' => env('LDAP_LOGGING', true),
        'channel' => env('LOG_CHANNEL', 'stack'),
        'level' => env('LOG_LEVEL', 'info'),
    ],

    'cache' => [
        'enabled' => env('LDAP_CACHE', true),
        'driver' => env('CACHE_DRIVER', 'file'),
    ],
];
