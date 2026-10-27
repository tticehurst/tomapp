<?php

return [
    'users' => [
        'name' => 'User Report',
        'description' => 'A report of all users in the system.',
        'roles' => ['admin'],
    ],
    'rooms' => [
        'name' => 'Room Report',
        'description' => 'A report of all rooms in the system.',
        'permission' => 'reports:rooms',
    ],
    'demo' => [
        'name' => 'Demo Report',
        'description' => 'A demo report that is open to any logged-in user.',
    ],
    'my students' => [
        'name' => 'My Students Report',
        'description' => 'A report of all students assigned to the logged-in lecturer.',
        'permission' => 'reports:my students',
    ],
];
