<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\ApiToken;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Lets API requests in if they carry a valid token: "Authorization: Bearer pi_...". */
final class RequireToken
{
    private const REQUESTS_PER_MINUTE = 120;

    public function __construct(private Auth $auth)
    {
    }

    public function check(Request $request): ?Response
    {
        $header = (string) $request->headers->get('Authorization');
        $token = preg_match('/^Bearer (pi_[a-f0-9]{64})$/i', $header, $match) === 1
            ? ApiToken::query()->with('user')->where('token_hash', hash('sha256', $match[1]))->first()
            : null;

        if ($token === null) {
            return $this->refuse(401, 'Send a valid API token', ['WWW-Authenticate' => 'Bearer']);
        }

        $minute = intdiv(time(), 60);
        if ($token->minute !== $minute) {
            $token->update(['minute' => $minute, 'requests' => 1]);
        } else {
            $token->increment('requests');
        }
        if ($token->requests > self::REQUESTS_PER_MINUTE) {
            return $this->refuse(429, 'Too many requests', ['Retry-After' => (string) (60 - time() % 60)]);
        }

        $this->auth->actAs($token->user);

        return null;
    }

    private function refuse(int $status, string $message, array $headers): Response
    {
        return new JsonResponse(['error' => ['message' => $message]], $status, $headers);
    }
}
