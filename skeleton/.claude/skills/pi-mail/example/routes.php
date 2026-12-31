<?php

// Inside the GuestsOnly guard in app/routes.php:

$router->get('/forgot-password', [PasswordResetController::class, 'ask'], 'password.forgot');
$router->post('/forgot-password', [PasswordResetController::class, 'send'], 'password.send');

// Outside any guard, because the link may be opened by someone who is still logged in:

$router->get('/reset-password/{token<[a-f0-9]{64}>}', [PasswordResetController::class, 'choose'], 'password.reset');
$router->post('/reset-password/{token<[a-f0-9]{64}>}', [PasswordResetController::class, 'save'], 'password.save');
