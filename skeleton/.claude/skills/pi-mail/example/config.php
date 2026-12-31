<?php

// Add this to the array in config.php.

    'mail' => [
        'dsn' => getenv('MAILER_DSN') ?: '',
        'from' => getenv('MAIL_FROM') ?: 'app@example.com',
    ],
