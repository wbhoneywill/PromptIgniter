<?php

declare(strict_types=1);

namespace PromptIgniter;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * A friendly face on Symfony's router.
 *
 *     $router->get('/posts/{id<\d+>}', [PostController::class, 'show'], 'posts.show');
 */
final class Router
{
    public readonly RouteCollection $routes;

    public function __construct()
    {
        $this->routes = new RouteCollection();
    }

    /** @param array{class-string, string} $handler */
    public function get(string $path, array $handler, string $name): void
    {
        $this->add('GET', $path, $handler, $name);
    }

    /** @param array{class-string, string} $handler */
    public function post(string $path, array $handler, string $name): void
    {
        $this->add('POST', $path, $handler, $name);
    }

    /** @return array{array{class-string, string}, array<string, string>} the handler and its placeholders */
    public function match(Request $request): array
    {
        $context = (new RequestContext())->fromRequest($request);
        $match = (new UrlMatcher($this->routes, $context))->matchRequest($request);
        $handler = $match['_handler'];
        unset($match['_handler'], $match['_route']);

        return [$handler, $match];
    }

    public function url(string $name, array $params = []): string
    {
        return (new UrlGenerator($this->routes, new RequestContext()))->generate($name, $params);
    }

    private function add(string $method, string $path, array $handler, string $name): void
    {
        if ($this->routes->get($name) !== null) {
            throw new \LogicException("There is already a route named '$name'.");
        }

        $this->routes->add($name, new Route($path, ['_handler' => $handler], methods: [$method]));
    }
}
