<?php

return [
    'demo' => [
        'name' => 'Demo report',
        'description' => 'A demo report that is open to any logged-in user.',
    ],
    'my rooms' => [
        'name' => 'My rooms report',
        'description' => 'A report of all rooms assigned to the logged-in lecturer.',
        'permission' => 'reports:my rooms',
    ],
];
