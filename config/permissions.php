<?php

return [
    // Every permission that should exist
    'permissions' => [
        // access
        'access admin',
        'access inventory',
        'access reports',
        // reports
        'reports:rooms',
        'reports:my students',
        'reports:my rooms',
        // Foghorn desktop alerts
        'access alerts',         // send alerts to the rooms you manage
        'alerts:lock screens',   // lock the screens in those rooms
        'alerts:all rooms',      // send to any room, not only your own
        'alerts:everyone',       // send to every computer
        'alerts:schedule',       // schedule alerts for later, or every week
    ],

    // Role => permissions. Use ['*'] for "all permissions"
    'roles' => [
        'admin' => ['*'],
        'lecturer' => ['access reports', 'reports:my students', 'reports:my rooms', 'access alerts', 'alerts:lock screens', 'alerts:schedule'],
    ],
];
