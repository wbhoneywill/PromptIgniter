<?php

// Inside the RequireLogin guard in app/routes.php:

$router->get('/api-tokens', [ApiTokenController::class, 'index'], 'tokens.index');
$router->post('/api-tokens', [ApiTokenController::class, 'store'], 'tokens.store');
$router->post('/api-tokens/{id<\d+>}/delete', [ApiTokenController::class, 'delete'], 'tokens.delete');

// In a guard of their own. Every API path must start with /api/.

$router->guard(RequireToken::class, function (Router $router): void {
    $router->get('/api/clients', [ClientApiController::class, 'index'], 'api.clients.index');
    $router->post('/api/clients', [ClientApiController::class, 'store'], 'api.clients.store');
    $router->get('/api/clients/{id<\d+>}', [ClientApiController::class, 'show'], 'api.clients.show');
    $router->patch('/api/clients/{id<\d+>}', [ClientApiController::class, 'update'], 'api.clients.update');
    $router->delete('/api/clients/{id<\d+>}', [ClientApiController::class, 'delete'], 'api.clients.delete');
});
