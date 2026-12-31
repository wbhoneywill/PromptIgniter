<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Auth;
use Closure;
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
            'password' => ['required', 'string', 'min:12', 'confirmed', $this->hashable(...)],
        ]);
        $auth->register($data['name'], $data['email'], $data['password']);

        return $redirect->to('home', message: "Welcome, {$data['name']}.");
    }

    /** PHP's password hashing ignores everything after 72 bytes and rejects null bytes. */
    private function hashable(string $field, mixed $value, Closure $fail): void
    {
        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $fail('The password is too long or contains characters that cannot be used.');
        }
    }
}
