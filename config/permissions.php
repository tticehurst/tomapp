<?php

return [
    // Every permission that should exist
    'permissions' => [
        'access admin',
        'access tickets',
        'access inventory',
        'access reports',

    ],

    // Role => permissions. Use ['*'] for "all permissions"
    'roles' => [
        'admin' => ['*'],
        'lecturer' => ['access reports'],
    ],
];
