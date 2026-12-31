<?php

declare(strict_types=1);

namespace App\Auth;

use App\Mail\Mailer;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use PromptIgniter\App;

/** One-time links for people who have forgotten their password. */
final class PasswordReset
{
    private const VALID_FOR = 60 * 60;
    private const WAIT_BETWEEN_EMAILS = 2 * 60;

    public function __construct(private App $app, private Mailer $mailer, private Auth $auth)
    {
    }

    /** Emails a link if the address has an account and wasn't sent one a moment ago. */
    public function send(string $email): void
    {
        $user = User::query()->where('email', $email)->first();
        if ($user === null || $this->resets()->where('user_id', $user->id)->where('sent_at', '>', time() - self::WAIT_BETWEEN_EMAILS)->exists()) {
            return;
        }

        // Only a hash is stored, so a copy of the database can't be used to take over accounts.
        $token = bin2hex(random_bytes(32));
        $this->resets()->updateOrInsert(
            ['user_id' => $user->id],
            ['token_hash' => hash('sha256', $token), 'sent_at' => time()],
        );

        try {
            $this->mailer->send($user->email, 'Reset your password', 'reset-password', ['user' => $user, 'token' => $token]);
        } catch (\Throwable $e) {
            // Let them try again straight away.
            $this->resets()->where('user_id', $user->id)->delete();
            throw $e;
        }
    }

    /** Whose link this is, or null if it is wrong, used or out of date. */
    public function find(string $token): ?User
    {
        $row = $this->resets()
            ->where('token_hash', hash('sha256', $token))
            ->where('sent_at', '>', time() - self::VALID_FOR)
            ->first();

        return $row === null ? null : User::query()->find($row->user_id);
    }

    public function finish(User $user, #[\SensitiveParameter] string $password): void
    {
        $this->app->database->getConnection()->transaction(function () use ($user, $password): void {
            $this->auth->changePassword($user, $password);
            $this->resets()->where('user_id', $user->id)->delete();
        });
    }

    private function resets(): Builder
    {
        return $this->app->database->getConnection()->table('password_resets');
    }
}
