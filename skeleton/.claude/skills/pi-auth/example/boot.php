<?php

declare(strict_types=1);

use App\Auth\Auth;
use Illuminate\Container\Container;
use PromptIgniter\View;

// Merge this into app/boot.php.

return function (Container $container, View $view): void {
    $container->scoped(Auth::class);
    $view->addFunction('user', fn () => $container->make(Auth::class)->user());
};
