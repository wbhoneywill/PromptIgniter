<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use PromptIgniter\View;

// Runs at the start of every request. Type-hint what you need, as in a controller.
// Use it to share one object across a request with $container->scoped(Thing::class), or to add a
// function to every template with $view->addFunction('name', ...). Don't use singleton() for anything
// about the current visitor.

return function (Container $container, View $view): void {
};
