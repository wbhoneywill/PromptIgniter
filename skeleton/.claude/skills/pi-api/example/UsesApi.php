<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

trait UsesApi
{
    protected function makeToken(User $user): string
    {
        $token = 'pi_' . bin2hex(random_bytes(32));
        $user->apiTokens()->create(['name' => 'Test', 'token_hash' => hash('sha256', $token)]);

        return $token;
    }

    protected function api(string $method, string $path, ?string $token, ?array $data = null): Response
    {
        return $this->app->handle(Request::create(
            $path,
            $method,
            cookies: [$this->session->getName() => 'test'],
            server: ['CONTENT_TYPE' => 'application/json'] + ($token === null ? [] : ['HTTP_AUTHORIZATION' => "Bearer $token"]),
            content: $data === null ? null : json_encode($data, JSON_THROW_ON_ERROR),
        ));
    }

    protected function json(Response $response): array
    {
        return json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
