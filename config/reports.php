<?php

return [
    // A report may be restricted by roles or by a permission; omitting both makes it available to any signed-in user.
    "users" => [
        "name" => "User report",
        "description" => "A report of all users in the system.",
        "roles" => ["admin"],
        "formats" => ["pdf", "csv"]
    ],
    "rooms" => [
        "name" => "Room report",
        "description" => "A report of all rooms in the system.",
        "permission" => "reports:rooms",
        "formats" => ["pdf", "csv"]
    ],
    "demo" => [
        "name" => "Demo report",
        "description" => "A demo report that is open to any logged-in user.",
        "formats" => ["csv"]
    ],
    "my students" => [
        "name" => "My students report",
        "description" => "A report of all students assigned to the logged-in lecturer.",
        "permission" => "reports:my students",
        "formats" => ["pdf", "csv"]
    ],
    "my rooms" => [
        "name" => "My rooms report",
        "description" => "A report of all rooms assigned to the logged-in lecturer.",
        "permission" => "reports:my rooms",
        "formats" => ["pdf", "csv"]
    ]
];
