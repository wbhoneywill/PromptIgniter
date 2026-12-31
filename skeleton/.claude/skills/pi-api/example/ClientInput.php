<?php

declare(strict_types=1);

namespace App\Input;

use App\Auth\Auth;
use App\Models\Client;
use Illuminate\Validation\Rule;
use PromptIgniter\Validator;
use Symfony\Component\HttpFoundation\Request;

/** The rules for a client, shared by the web pages and the API so they can't drift apart. */
final class ClientInput
{
    public function __construct(private Validator $validator, private Auth $auth)
    {
    }

    /** @param bool $partial only check the fields that were sent, for API updates */
    public function read(Request $request, ?Client $client = null, bool $partial = false): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('clients', 'email')->where('user_id', $this->auth->requireUser()->id)->ignore($client?->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
        if ($partial) {
            $rules = array_map(fn (array $rule): array => ['sometimes', ...$rule], $rules);
        }

        return $this->validator->validate($request, $rules);
    }
}
