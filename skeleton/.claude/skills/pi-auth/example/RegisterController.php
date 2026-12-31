<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Auth;
use App\Auth\PasswordRules;
use PromptIgniter\Redirect;
use PromptIgniter\Validator;
use PromptIgniter\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class RegisterController
{
    public function show(View $view): string
    {
        return $view->render('auth/register.twig');
    }

    public function register(Request $request, Validator $validator, Auth $auth, Redirect $redirect): Response
    {
        // Lower case, so Ada@example.com and ada@example.com are one account.
        $request->request->set('email', mb_strtolower(trim($request->request->getString('email'))));

        $data = $validator->validate($request, [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => PasswordRules::all(),
        ]);
        $auth->register($data['name'], $data['email'], $data['password']);

        return $redirect->to('home', message: "Welcome, {$data['name']}.");
    }
}
