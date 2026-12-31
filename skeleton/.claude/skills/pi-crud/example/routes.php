<?php

// Add these lines to app/routes.php. A form posts to the URL that shows it.

$router->get('/clients', [ClientController::class, 'index'], 'clients.index');
$router->get('/clients/new', [ClientController::class, 'create'], 'clients.create');
$router->post('/clients/new', [ClientController::class, 'store'], 'clients.store');
$router->get('/clients/{id<\d+>}', [ClientController::class, 'show'], 'clients.show');
$router->get('/clients/{id<\d+>}/edit', [ClientController::class, 'edit'], 'clients.edit');
$router->post('/clients/{id<\d+>}/edit', [ClientController::class, 'update'], 'clients.update');
$router->post('/clients/{id<\d+>}/delete', [ClientController::class, 'delete'], 'clients.delete');
