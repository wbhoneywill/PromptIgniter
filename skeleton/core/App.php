<?php

declare(strict_types=1);

namespace PromptIgniter;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Database;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Throwable;

/** Wires everything together and turns a Request into a Response. */
final class App
{
    public readonly Container $container;
    public readonly Router $router;
    public readonly Database $database;
    public readonly array $config;

    public function __construct(
        public readonly string $root,
        array $config = [],
        private ?SessionInterface $session = null,
    ) {
        $this->config = array_replace(require $root . '/config.php', $config);
        $this->container = new Container();
        $this->database = $this->connect($this->config['database']);

        $this->router = new Router();
        (require $root . '/app/routes.php')($this->router);

        $this->container->instance(self::class, $this);
        $this->container->instance(Router::class, $this->router);
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->dispatch($request);
        } catch (ResourceNotFoundException | ModelNotFoundException) {
            $response = $this->error(404, 'Page not found');
        } catch (MethodNotAllowedException $e) {
            $response = $this->error(405, 'Method not allowed');
            $response->headers->set('Allow', implode(', ', $e->getAllowedMethods()));
        } catch (HttpException $e) {
            $response = $this->error($e->status, $e->getMessage());
        } catch (Throwable $e) {
            error_log((string) $e);
            $response = $this->error(500, 'Something went wrong', $this->config['debug'] ? (string) $e : null);
        }

        return $response->prepare($request);
    }

    private function dispatch(Request $request): Response
    {
        $session = $this->session ??= $this->startSession($request);
        $request->setSession($session);

        $csrf = new Csrf($session);
        $view = new View($this, $csrf);

        $this->container->instance(Request::class, $request);
        $this->container->instance(SessionInterface::class, $session);
        $this->container->instance(View::class, $view);

        [$handler, $params] = $this->router->match($request);
        $csrf->check($request);

        // The container fills in type-hinted arguments; route placeholders match by name.
        [$class, $method] = $handler;
        $result = $this->container->call([$this->container->make($class), $method], $params);

        return match (true) {
            $result instanceof Response => $result,
            is_array($result) => new JsonResponse($result),
            default => new Response((string) $result),
        };
    }

    private function error(int $status, string $message, ?string $trace = null): Response
    {
        $e = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);

        // Plain PHP rather than Twig, so it still works when a template is what broke.
        ob_start();
        require __DIR__ . '/error.php';

        return new Response((string) ob_get_clean(), $status);
    }

    private function startSession(Request $request): SessionInterface
    {
        return new Session(new NativeSessionStorage([
            'use_strict_mode' => 1,
            'cookie_httponly' => 1,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $request->isSecure() ? 1 : 0,
        ]));
    }

    private function connect(array $config): Database
    {
        $file = $config['database'];
        if ($config['driver'] === 'sqlite' && $file !== ':memory:' && !is_file($file)) {
            touch($file);
        }

        $database = new Database();
        $database->addConnection($config);
        $database->setAsGlobal();
        $database->bootEloquent();

        return $database;
    }
}
