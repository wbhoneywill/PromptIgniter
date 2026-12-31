<?php

declare(strict_types=1);

namespace PromptIgniter;

use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Markup;
use Twig\TwigFunction;

/** Renders Twig templates from app/views. Output is HTML-escaped by default. */
final class View
{
    private Environment $twig;
    private array $flashed = [];

    public function __construct(App $app, Csrf $csrf, private Request $request)
    {
        $this->twig = new Environment(new FilesystemLoader($app->root . '/app/views'), [
            'strict_variables' => true,
            // By file name: plain text for name.txt.twig, HTML for everything else.
            'autoescape' => 'name',
            'cache' => $app->config['debug'] ? false : $app->root . '/storage/twig',
            'auto_reload' => true,
        ]);

        $this->twig->addGlobal('app_name', $app->config['name']);
        $this->twig->addFunction(new TwigFunction('url', $app->router->url(...)));
        $this->twig->addFunction(new TwigFunction(
            'full_url',
            fn (string $name, array $params = []): string => $app->config['url'] . $app->router->url($name, $params),
        ));
        $this->twig->addFunction(new TwigFunction('csrf_field', fn () => new Markup(
            '<input type="hidden" name="_token" value="' . $csrf->token() . '">',
            'UTF-8',
        )));

        // For forms: the message for a field, and what was typed before the form came back with errors.
        $this->twig->addFunction(new TwigFunction('error', fn (string $field) => $this->flashed('errors')[$field] ?? null));
        $this->twig->addFunction(new TwigFunction('old', function (string $field, mixed $default = null): mixed {
            $old = $this->flashed('old');
            $value = $old === [] ? $default : ($old[$field] ?? null);

            return is_array($value) ? null : $value;
        }));
        $this->twig->addFunction(new TwigFunction('message', fn () => $this->flashed('message')[0] ?? null));
    }

    /** Adds a function that every template can call. Its output is escaped like any other value. */
    public function addFunction(string $name, callable $function): void
    {
        $this->twig->addFunction(new TwigFunction($name, $function));
    }

    public function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }

    /** Flashed data lasts for one page. Visitors without a session have none, so don't start one to look. */
    private function flashed(string $type): array
    {
        return $this->flashed[$type] ??= $this->request->hasPreviousSession()
            ? $this->request->getSession()->getFlashBag()->get($type)
            : [];
    }
}
