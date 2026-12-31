<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Auth;
use PromptIgniter\Redirect;
use PromptIgniter\Validator;
use PromptIgniter\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** The page where people create and delete their own API tokens. */
final class ApiTokenController
{
    public function __construct(private Auth $auth, private View $view)
    {
    }

    public function index(): string
    {
        return $this->page();
    }

    public function store(Request $request, Validator $validator): Response
    {
        $data = $validator->validate($request, ['name' => 'required|string|max:100']);
        $token = 'pi_' . bin2hex(random_bytes(32));
        $this->auth->requireUser()->apiTokens()->create([
            'name' => $data['name'],
            'token_hash' => hash('sha256', $token),
        ]);

        // Shown here and never again. Only its hash is stored.
        return new Response($this->page($token), headers: ['Cache-Control' => 'no-store']);
    }

    public function delete(int $id, Redirect $redirect): Response
    {
        $this->auth->requireUser()->apiTokens()->findOrFail($id)->delete();

        return $redirect->to('tokens.index', message: 'Token deleted. Anything using it has stopped working.');
    }

    private function page(?string $token = null): string
    {
        return $this->view->render('auth/api-tokens.twig', [
            'tokens' => $this->auth->requireUser()->apiTokens()->orderByDesc('id')->get(),
            'new_token' => $token,
        ]);
    }
}
