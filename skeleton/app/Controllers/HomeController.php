<?php

declare(strict_types=1);

namespace App\Controllers;

use PromptIgniter\View;

final class HomeController
{
    public function show(View $view): string
    {
        return $view->render('home.twig');
    }
}
