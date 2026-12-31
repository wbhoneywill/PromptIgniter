<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Client;
use Illuminate\Validation\Rule;
use PromptIgniter\Redirect;
use PromptIgniter\Validator;
use PromptIgniter\View;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ClientController
{
    public function index(View $view): string
    {
        return $view->render('clients/index.twig', [
            'clients' => Client::query()->orderBy('name')->orderBy('id')->paginate(25),
        ]);
    }

    public function show(int $id, View $view): string
    {
        return $view->render('clients/show.twig', ['client' => Client::query()->findOrFail($id)]);
    }

    public function create(View $view): string
    {
        return $view->render('clients/form.twig', ['client' => new Client()]);
    }

    public function store(Request $request, Validator $validator, Redirect $redirect): Response
    {
        $client = Client::query()->create($validator->validate($request, $this->rules()));

        return $redirect->to('clients.show', ['id' => $client->id], 'Client added.');
    }

    public function edit(int $id, View $view): string
    {
        return $view->render('clients/form.twig', ['client' => Client::query()->findOrFail($id)]);
    }

    public function update(int $id, Request $request, Validator $validator, Redirect $redirect): Response
    {
        $client = Client::query()->findOrFail($id);
        $client->update($validator->validate($request, $this->rules($client)));

        return $redirect->to('clients.show', ['id' => $client->id], 'Client saved.');
    }

    public function delete(int $id, Redirect $redirect): Response
    {
        Client::query()->findOrFail($id)->delete();

        return $redirect->to('clients.index', message: 'Client deleted.');
    }

    private function rules(?Client $client = null): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('clients', 'email')->ignore($client?->id)],
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:5000',
        ];
    }
}
