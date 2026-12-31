<?php

declare(strict_types=1);

namespace PromptIgniter;

use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Database;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\Paginator;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\NativeFileSessionHandler;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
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

    /** Whether this request is for an address under /api/. */
    private bool $isApi = false;

    public function __construct(
        public readonly string $root,
        array $config = [],
        private ?FlashBagAwareSessionInterface $session = null,
    ) {
        $this->loadEnvironment($root . '/.env');
        $this->config = array_replace(require $root . '/config.php', $config);
        $this->container = new Container();
        $this->database = $this->connect($this->config['database']);

        $this->router = new Router();
        (require $root . '/app/routes.php')($this->router);

        $this->container->instance(Container::class, $this->container);
        $this->container->instance(self::class, $this);
        $this->container->instance(Router::class, $this->router);
    }

    public function handle(Request $request): Response
    {
        $this->isApi = str_starts_with(rawurldecode($request->getPathInfo()), '/api/');

        try {
            $response = $this->dispatch($request);
        } catch (ResourceNotFoundException | ModelNotFoundException) {
            $response = $this->error(404, 'Page not found');
        } catch (MethodNotAllowedException $e) {
            $response = $this->error(405, 'Method not allowed');
            $response->headers->set('Allow', implode(', ', $e->getAllowedMethods()));
        } catch (InvalidInput $e) {
            if ($this->isApi) {
                $response = new JsonResponse(['error' => ['message' => $e->getMessage(), 'fields' => $e->errors]], 422);
            } else {
                // Forms post to the URL that shows them, so "back to the form" is this same URL.
                $this->session->getFlashBag()->set('errors', $e->errors);
                $this->session->getFlashBag()->set('old', $e->old);
                $response = new RedirectResponse($request->getRequestUri(), 303);
            }
        } catch (BadRequestException | JsonException) {
            $response = $this->error(400, 'That request did not make sense');
        } catch (HttpException $e) {
            $response = $this->error($e->status, $e->getMessage());
        } catch (Throwable $e) {
            error_log((string) $e);
            $response = $this->error(500, 'Something went wrong', $this->config['debug'] ? (string) $e : null);
        }

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'same-origin',
        ]);

        return $response->prepare($request);
    }

    private function dispatch(Request $request): Response
    {
        // API requests get an empty, throwaway session. They prove who they are with a token on every request,
        // never with a browser's login cookie, which is what makes it safe for them to skip the CSRF check.
        $session = $this->isApi
            ? new Session(new MockArraySessionStorage())
            : $this->session ??= $this->startSession($request);
        $request->setSession($session);

        $csrf = new Csrf($session);
        $view = new View($this, $csrf, $request);

        Paginator::currentPathResolver(fn (): string => $request->getPathInfo());
        Paginator::currentPageResolver(fn (string $name = 'page'): int => min(max(1, $request->query->getInt($name, 1)), 1_000_000));

        // Anything registered with scoped() lasts for one request, so it can never leak into the next visitor's.
        $this->container->forgetScopedInstances();
        $this->container->instance(Request::class, $request);
        $this->container->instance(SessionInterface::class, $session);
        $this->container->instance(FlashBagAwareSessionInterface::class, $session);
        $this->container->instance(View::class, $view);

        $this->container->call(require $this->root . '/app/boot.php');

        [$handler, $params, $guards] = $this->router->match($request);

        if (!$this->isApi) {
            $csrf->check($request);
        } elseif ($request->getContentTypeFormat() === 'json' && $request->getContent() !== '') {
            $request->request->replace($request->toArray());
        }

        foreach ($guards as $guard) {
            $stopped = $this->container->call([$this->container->make($guard), 'check']);
            if ($stopped instanceof Response) {
                return $stopped;
            }
        }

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
        if ($this->isApi) {
            return new JsonResponse(['error' => array_filter(['message' => $message, 'trace' => $trace])], $status);
        }

        $e = fn (string $text): string => htmlspecialchars($text, ENT_QUOTES);

        // Plain PHP rather than Twig, so it still works when a template is what broke.
        ob_start();
        require __DIR__ . '/error.php';

        return new Response((string) ob_get_clean(), $status);
    }

    /** Reads .env if there is one. Real environment variables win over it. */
    private function loadEnvironment(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        foreach ((new Dotenv())->parse((string) file_get_contents($file), $file) as $name => $value) {
            if (getenv($name) === false) {
                putenv("$name=$value");
            }
        }
    }

    private function startSession(Request $request): FlashBagAwareSessionInterface
    {
        // Kept in the app's own folder, under its own cookie name, so other PHP apps can't expire or clash with them.
        $folder = $this->root . '/storage/sessions';
        if (!is_dir($folder)) {
            mkdir($folder, 0700, true);
        }
        $lifetime = $this->config['session_days'] * 86400;

        return new Session(new NativeSessionStorage([
            'name' => 'pi_' . substr(sha1($this->config['name']), 0, 12),
            'cookie_lifetime' => $lifetime,
            'gc_maxlifetime' => $lifetime,
            'gc_probability' => 1,
            'gc_divisor' => 100,
            'use_strict_mode' => 1,
            'cookie_httponly' => 1,
            'cookie_samesite' => 'Lax',
            'cookie_secure' => $request->isSecure() ? 1 : 0,
        ], new NativeFileSessionHandler($folder)));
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

        // While developing, fail loudly on a query per row and on fields missing from $fillable.
        Eloquent::preventLazyLoading($this->config['debug']);
        Eloquent::preventSilentlyDiscardingAttributes($this->config['debug']);

        return $database;
    }
}
