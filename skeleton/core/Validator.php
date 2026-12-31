<?php

declare(strict_types=1);

namespace PromptIgniter;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\DatabasePresenceVerifier;
use Illuminate\Validation\Factory;
use Symfony\Component\HttpFoundation\Request;

/**
 * Laravel's validation rules, for form posts.
 *
 *     $data = $validator->validate($request, ['email' => 'required|email|max:255']);
 *
 * Returns only the fields you gave rules for. Text is trimmed and empty text becomes null.
 */
final class Validator
{
    private Factory $factory;

    public function __construct(App $app)
    {
        $messages = dirname((string) (new \ReflectionClass(Translator::class))->getFileName()) . '/lang';
        $this->factory = new Factory(new Translator(new FileLoader(new Filesystem(), $messages), 'en'));
        $this->factory->setPresenceVerifier(new DatabasePresenceVerifier($app->database->getDatabaseManager()));
    }

    /**
     * @param array<string, mixed>  $rules
     * @param array<string, string> $names friendlier field names for messages: ['due_on' => 'due date']
     */
    public function validate(Request $request, array $rules, array $names = []): array
    {
        $input = $this->clean($request->request->all());
        $validator = $this->factory->make($input, $rules, [], $names);

        if ($validator->fails()) {
            $old = array_filter(
                $input,
                fn (string|int $field): bool => $field !== '_token' && !$this->isPassword($field),
                ARRAY_FILTER_USE_KEY,
            );

            throw new InvalidInput(array_map(fn (array $errors) => $errors[0], $validator->errors()->toArray()), $old);
        }

        return $validator->validated();
    }

    private function clean(array $input): array
    {
        foreach ($input as $field => $value) {
            if (is_array($value)) {
                $input[$field] = $this->clean($value);
            } elseif (is_string($value) && !$this->isPassword($field)) {
                $value = trim($value);
                $input[$field] = $value === '' ? null : $value;
            }
        }

        return $input;
    }

    private function isPassword(string|int $field): bool
    {
        return str_contains((string) $field, 'password');
    }
}
