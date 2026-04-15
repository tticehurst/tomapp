<?php

return [
    'default' => 'default',

    'connections' => [
        'default' => [
            'hosts' => ['localhost'],
            'base_dn' => 'dc=local,dc=com',
            'username' => 'cn=admin,dc=local,dc=com',
            'password' => 'secret',
            'options' => [
                // Optional: Skip certificate verification (for testing purposes)
                LDAP_OPT_X_TLS_REQUIRE_CERT => LDAP_OPT_X_TLS_NEVER,
            ],
        ],
    ],
];
