<?php

declare(strict_types=1);

namespace App\Auth;

use Closure;

/** What a new password must satisfy. The form needs a matching password_confirmation field. */
final class PasswordRules
{
    public static function all(): array
    {
        return ['required', 'string', 'min:12', 'confirmed', self::hashable(...)];
    }

    /** PHP's password hashing ignores everything after 72 bytes and rejects null bytes. */
    private static function hashable(string $field, mixed $value, Closure $fail): void
    {
        if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
            $fail('The password is too long or contains characters that cannot be used.');
        }
    }
}
