<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Auth;
use App\Auth\PasswordReset;
use App\Auth\PasswordRules;
use PromptIgniter\HttpException;
use PromptIgniter\Redirect;
use PromptIgniter\Validator;
use PromptIgniter\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class PasswordResetController
{
    private const EXPIRED = 'This link has expired or been used. Ask for a new one from the login page.';

    public function __construct(private PasswordReset $resets)
    {
    }

    public function ask(View $view): string
    {
        return $view->render('auth/forgot-password.twig');
    }

    public function send(Request $request, Validator $validator, Redirect $redirect): Response
    {
        $data = $validator->validate($request, ['email' => 'required|string|email|max:255']);

        try {
            $this->resets->send(mb_strtolower($data['email']));
        } catch (\Throwable $e) {
            // Same answer as usual, so an error can't reveal who has an account.
            error_log((string) $e);
        }

        return $redirect->to('login', message: 'If that address has an account, a link is on its way. It works for an hour.');
    }

    public function choose(string $token, View $view): string
    {
        $this->resets->find($token) ?? throw new HttpException(410, self::EXPIRED);

        return $view->render('auth/reset-password.twig');
    }

    public function save(string $token, Request $request, Validator $validator, Auth $auth, Redirect $redirect): Response
    {
        $user = $this->resets->find($token) ?? throw new HttpException(410, self::EXPIRED);
        $data = $validator->validate($request, ['password' => PasswordRules::all()]);

        $this->resets->finish($user, $data['password']);
        $auth->logout();

        return $redirect->to('login', message: 'Password changed. You can log in with it now.');
    }
}
