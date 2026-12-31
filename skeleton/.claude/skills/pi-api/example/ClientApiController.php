<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Auth\Auth;
use App\Input\ClientInput;
use App\Models\Client;
use PromptIgniter\Router;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ClientApiController
{
    public function __construct(private Auth $auth, private ClientInput $input)
    {
    }

    public function index(): array
    {
        $page = $this->auth->requireUser()->clients()->orderBy('id')->paginate(50);

        return [
            'data' => array_map($this->present(...), $page->items()),
            'page' => $page->currentPage(),
            'pages' => $page->lastPage(),
            'total' => $page->total(),
        ];
    }

    public function show(int $id): array
    {
        return ['data' => $this->present($this->auth->requireUser()->clients()->findOrFail($id))];
    }

    public function store(Request $request, Router $router): Response
    {
        $client = $this->auth->requireUser()->clients()->create($this->input->read($request));

        return new JsonResponse(
            ['data' => $this->present($client->refresh())],
            201,
            ['Location' => $router->url('api.clients.show', ['id' => $client->id])],
        );
    }

    public function update(int $id, Request $request): array
    {
        $client = $this->auth->requireUser()->clients()->findOrFail($id);
        $client->update($this->input->read($request, $client, partial: true));

        return ['data' => $this->present($client)];
    }

    public function delete(int $id): Response
    {
        $this->auth->requireUser()->clients()->findOrFail($id)->delete();

        return new Response(status: 204);
    }

    /** Lists each field on purpose, so a column added later isn't published by accident. */
    private function present(Client $client): array
    {
        return [
            'id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'phone' => $client->phone,
            'notes' => $client->notes,
            'created_at' => $client->created_at->toIso8601String(),
            'updated_at' => $client->updated_at->toIso8601String(),
        ];
    }
}
