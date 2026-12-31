<?php

// Merge this into app/routes.php. Everything that needs a login goes inside the RequireLogin guard.

$router->guard(GuestsOnly::class, function (Router $router): void {
    $router->get('/login', [LoginController::class, 'show'], 'login');
    $router->post('/login', [LoginController::class, 'login'], 'login.submit');
    $router->get('/register', [RegisterController::class, 'show'], 'register');
    $router->post('/register', [RegisterController::class, 'register'], 'register.submit');
});

$router->guard(RequireLogin::class, function (Router $router): void {
    $router->post('/logout', [LoginController::class, 'logout'], 'logout');
});
