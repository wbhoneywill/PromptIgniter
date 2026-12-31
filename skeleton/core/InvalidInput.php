<?php

declare(strict_types=1);

namespace PromptIgniter;

/** Thrown by Validator. App catches it and sends the visitor back to the form with their input and errors. */
final class InvalidInput extends \RuntimeException
{
    /**
     * @param array<string, string> $errors the first error for each field
     * @param array<string, mixed>  $old    what they typed, minus passwords
     */
    public function __construct(public readonly array $errors, public readonly array $old)
    {
        parent::__construct('Some fields need attention.');
    }
}
