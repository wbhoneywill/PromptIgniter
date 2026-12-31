<?php

declare(strict_types=1);

namespace PromptIgniter;

/** Throw this anywhere to stop and show an error page: throw new HttpException(403, 'Not yours'). */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message)
    {
        parent::__construct($message);
    }
}
