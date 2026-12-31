<?php

declare(strict_types=1);

use PromptIgniter\App;
use Symfony\Component\HttpFoundation\Request;

// Let PHP's built-in server hand out CSS, images and so on itself.
if (PHP_SAPI === 'cli-server') {
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $file = str_contains($path, "\0") ? false : realpath(__DIR__ . $path);
    if ($file !== false && is_file($file) && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)) {
        return false;
    }
}

require dirname(__DIR__) . '/vendor/autoload.php';

(new App(dirname(__DIR__)))->handle(Request::createFromGlobals())->send();
