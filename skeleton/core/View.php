<?php

declare(strict_types=1);

namespace PromptIgniter;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Markup;
use Twig\TwigFunction;

/** Renders Twig templates from app/views. Output is HTML-escaped by default. */
final class View
{
    private Environment $twig;

    public function __construct(App $app, Csrf $csrf)
    {
        $this->twig = new Environment(new FilesystemLoader($app->root . '/app/views'), [
            'strict_variables' => true,
            'cache' => $app->config['debug'] ? false : $app->root . '/storage/twig',
            'auto_reload' => true,
        ]);

        $this->twig->addGlobal('app_name', $app->config['name']);
        $this->twig->addFunction(new TwigFunction('url', $app->router->url(...)));
        $this->twig->addFunction(new TwigFunction('csrf_field', fn () => new Markup(
            '<input type="hidden" name="_token" value="' . $csrf->token() . '">',
            'UTF-8',
        )));
    }

    public function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }
}
