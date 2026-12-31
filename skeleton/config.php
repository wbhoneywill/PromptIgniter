<?php

return [
    'name' => json_decode(file_get_contents(__DIR__ . '/igniter.json'), true)['name'],

    // Off unless asked for, so a deployed app never leaks stack traces.
    // `php ignite serve` turns it on for local development.
    'debug' => filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOL),

    // How long a visitor stays recognised, which includes staying logged in.
    'session_days' => 14,

    'database' => [
        'driver' => 'sqlite',
        'database' => getenv('DB_PATH') ?: __DIR__ . '/storage/app.sqlite',
        'foreign_key_constraints' => true,
    ],
];
