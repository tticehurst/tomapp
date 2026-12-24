<?php

return [
    // Every permission that should exist
    "permissions" => [
        // access
        "access admin",
        "access inventory",
        "access reports",
        // reports
        "reports:rooms",
        "reports:my students",
        "reports:my rooms",
        // settings
        "settings:general",
        "settings:security",
        "settings:ldap"
    ],

    // Role => permissions. Use ['*'] for "all permissions"
    "roles" => [
        "admin" => ["*"],
        "lecturer" => ["access reports", "reports:my students", "reports:my rooms"],
        "settings manager" => ["settings:general", "settings:security", "settings:ldap"]
    ]
];
