<?php

declare(strict_types=1);

namespace App\Auth;

use PromptIgniter\Redirect;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/** Sends visitors to log in, then back to the page they wanted. */
final class RequireLogin
{
    public function __construct(private Auth $auth, private Redirect $redirect)
    {
    }

    public function check(Request $request, SessionInterface $session): ?Response
    {
        if ($this->auth->user() !== null) {
            return null;
        }

        if ($request->isMethod('GET')) {
            $session->set('_wanted', $request->getRequestUri());
        }

        return $this->redirect->to('login', message: 'Please log in first.');
    }
}
