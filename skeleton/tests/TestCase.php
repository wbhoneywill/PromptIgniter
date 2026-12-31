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
            'url' => 'http://localhost',
            'mail' => ['dsn' => '', 'from' => 'app@example.com'], // never send real email from a test
            'database' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true],
        ], $this->session);
        (new Migrator($this->app->database, dirname(__DIR__) . '/app/migrations'))->run();
    }

    protected function get(string $path): Response
    {
        return $this->app->handle(Request::create($path, cookies: $this->cookies()));
    }

    /** Submits a form, with a valid CSRF token unless you pass your own _token. */
    protected function post(string $path, array $data = []): Response
    {
        $data += ['_token' => (new Csrf($this->session))->token()];

        return $this->app->handle(Request::create($path, 'POST', $data, $this->cookies()));
    }

    /** Submits a form and follows the redirect, returning the page the visitor ends up on. */
    protected function submit(string $path, array $data = []): Response
    {
        $response = $this->post($path, $data);
        $this->assertStatus(303, $response);

        return $this->get((string) $response->headers->get('Location'));
    }

    protected function assertSee(string $text, Response $response): void
    {
        self::assertStringContainsString(htmlspecialchars($text, ENT_QUOTES), (string) $response->getContent());
    }

    protected function assertDontSee(string $text, Response $response): void
    {
        $this->assertStatus(200, $response); // or this would pass on any redirect or error page
        self::assertStringNotContainsString(htmlspecialchars($text, ENT_QUOTES), (string) $response->getContent());
    }

    private function cookies(): array
    {
        return [$this->session->getName() => 'test'];
    }

    protected function assertStatus(int $expected, Response $response): void
    {
        self::assertSame($expected, $response->getStatusCode(), strip_tags((string) $response->getContent()));
    }
}
