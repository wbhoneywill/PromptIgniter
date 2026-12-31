<?php

declare(strict_types=1);

namespace PromptIgniter;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;

/** Sends the visitor to a named route, with an optional message shown once on the next page. */
final class Redirect
{
    public function __construct(private Router $router, private FlashBagAwareSessionInterface $session)
    {
    }

    public function to(string $route, array $params = [], ?string $message = null): RedirectResponse
    {
        if ($message !== null) {
            $this->session->getFlashBag()->set('message', $message);
        }

        return new RedirectResponse($this->router->url($route, $params), 303);
    }
}
