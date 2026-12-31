<?php

declare(strict_types=1);

namespace App\Auth;

use PromptIgniter\Redirect;
use Symfony\Component\HttpFoundation\Response;

/** Keeps logged-in users away from the login and register pages. */
final class GuestsOnly
{
    public function __construct(private Auth $auth, private Redirect $redirect)
    {
    }

    public function check(): ?Response
    {
        return $this->auth->user() === null ? null : $this->redirect->to('home');
    }
}
