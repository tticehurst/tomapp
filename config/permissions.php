<?php

return [
    // Every permission that should exist
    "permissions" => [
        // access
        "access:settings",
        "access:inventory",
        "access:reports",
        "access:logs",
        // reports
        "reports:rooms",
        "reports:my students",
        "reports:my rooms",
        // settings
        "settings:general",
        "settings:security",
        "settings:ldap",
        "settings:users"
    ],

    // Role => permissions. Use ['*'] for "all permissions"
    "roles" => [
        "admin" => ["*"],
        "lecturer" => ["access:reports", "reports:my students", "reports:my rooms"],
        "settings manager" => ["access:settings", "settings:general", "settings:security", "settings:ldap"]
    ]
];
