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
        "reports:my rooms"
    ],

    // Role => permissions. The sync command expands ['*'] to the configured permission list.
    "roles" => [
        "admin" => ["*"],
        "lecturer" => ["access reports", "reports:my students", "reports:my rooms"]
    ]
];
