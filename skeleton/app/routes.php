<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use PromptIgniter\Router;

return function (Router $router): void {
    $router->get('/', [HomeController::class, 'show'], 'home');
};
