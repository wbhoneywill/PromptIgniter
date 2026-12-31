<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Auth;
use PromptIgniter\InvalidInput;
use PromptIgniter\Redirect;
use PromptIgniter\Validator;
use PromptIgniter\View;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class LoginController
{
    public function show(View $view): string
    {
        return $view->render('auth/login.twig');
    }

    public function login(
        Request $request,
        Validator $validator,
        Auth $auth,
        Redirect $redirect,
        SessionInterface $session,
    ): Response {
        $data = $validator->validate($request, [
            'email' => 'required|string|max:255',
            'password' => 'required|string',
        ]);
        $email = mb_strtolower($data['email']);

        if ($auth->tooManyFailures($email)) {
            throw new InvalidInput(['email' => 'Too many attempts. Wait 15 minutes and try again.'], ['email' => $email]);
        }
        if (!$auth->attempt($email, $data['password'])) {
            // The same message either way, so it doesn't reveal which emails have accounts.
            throw new InvalidInput(['email' => "That email and password don't match."], ['email' => $email]);
        }

        $wanted = $session->remove('_wanted');

        return $wanted === null ? $redirect->to('home') : new RedirectResponse($wanted, 303);
    }

    public function logout(Auth $auth, Redirect $redirect): Response
    {
        $auth->logout();

        return $redirect->to('home', message: 'You are logged out.');
    }
}
