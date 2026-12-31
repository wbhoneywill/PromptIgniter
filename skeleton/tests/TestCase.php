<?php

declare(strict_types=1);

namespace Tests;

use PromptIgniter\App;
use PromptIgniter\Csrf;
use PromptIgniter\Migrator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/** Runs the real app in memory: no web server, and a fresh migrated database for every test. */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected App $app;
    protected Session $session;

    protected function setUp(): void
    {
        $this->session = new Session(new MockArraySessionStorage());
        $this->app = new App(dirname(__DIR__), [
            'debug' => true,
            'database' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true],
        ], $this->session);
        (new Migrator($this->app->database, dirname(__DIR__) . '/app/migrations'))->run();
    }

    protected function get(string $path): Response
    {
        return $this->app->handle(Request::create($path));
    }

    /** Submits a form, with a valid CSRF token unless you pass your own _token. */
    protected function post(string $path, array $data = []): Response
    {
        $data += ['_token' => (new Csrf($this->session))->token()];

        return $this->app->handle(Request::create($path, 'POST', $data));
    }

    protected function assertStatus(int $expected, Response $response): void
    {
        self::assertSame($expected, $response->getStatusCode(), strip_tags((string) $response->getContent()));
    }
}
