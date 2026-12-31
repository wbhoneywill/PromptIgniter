<?php

declare(strict_types=1);

namespace PromptIgniter;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/** Stops other websites submitting forms on a visitor's behalf. */
final class Csrf
{
    public function __construct(private SessionInterface $session)
    {
    }

    public function token(): string
    {
        if (!$this->session->has('_csrf')) {
            $this->session->set('_csrf', bin2hex(random_bytes(32)));
        }

        return $this->session->get('_csrf');
    }

    public function check(Request $request): void
    {
        if ($request->isMethodSafe()) {
            return;
        }

        $sent = $request->request->all()['_token'] ?? $request->headers->get('X-CSRF-Token');

        if (!is_string($sent) || !hash_equals($this->token(), $sent)) {
            throw new HttpException(419, 'This form has expired. Go back, refresh and try again.');
        }
    }
}
