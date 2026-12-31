<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\User;
use Illuminate\Database\Capsule\Manager as Database;
use Illuminate\Database\Query\Builder;
use PromptIgniter\App;
use PromptIgniter\HttpException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/** Knows who is logged in. There is one per request, shared through app/boot.php. */
final class Auth
{
    private const WINDOW = 15 * 60;
    private const MAX_FAILURES_PER_ACCOUNT = 5;
    private const MAX_FAILURES_PER_ADDRESS = 50;

    private Database $database;
    private ?User $user = null;
    private bool $loaded = false;

    public function __construct(App $app, private Request $request, private SessionInterface $session)
    {
        $this->database = $app->database;
    }

    /** The logged-in user, or null. */
    public function user(): ?User
    {
        if (!$this->loaded) {
            $this->loaded = true;
            $id = $this->request->hasPreviousSession() ? $this->session->get('user_id') : null;
            $user = $id === null ? null : User::query()->find($id);
            // Changing the password changes the mark, which logs out every other session.
            $valid = $user !== null && hash_equals(self::mark($user), (string) $this->session->get('user_mark'));
            $this->user = $valid ? $user : null;
        }

        return $this->user;
    }

    /** The logged-in user, for code that only runs behind RequireLogin. */
    public function requireUser(): User
    {
        return $this->user() ?? throw new HttpException(403, 'Please log in first');
    }

    /** Creates the account. Only ever pass a plain password here; it is hashed before saving. */
    public function register(string $name, string $email, #[\SensitiveParameter] string $password): User
    {
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        $this->login($user);

        return $user;
    }

    /** Logs in if the details are right. */
    public function attempt(string $email, #[\SensitiveParameter] string $password): bool
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            // Take as long as a real check would, so timing doesn't reveal who has an account.
            password_hash('nobody', PASSWORD_DEFAULT);
        }

        if ($user === null || !password_verify($password, $user->password)) {
            $this->failures()->insert(['email' => $email, 'ip' => $this->ip(), 'failed_at' => time()]);

            return false;
        }

        if (password_needs_rehash($user->password, PASSWORD_DEFAULT)) {
            $user->update(['password' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        $this->failures()->where('email', $email)->where('ip', $this->ip())->delete();
        $this->login($user);

        return true;
    }

    public function tooManyFailures(string $email): bool
    {
        $this->failures()->where('failed_at', '<', time() - self::WINDOW)->delete();
        $fromHere = $this->failures()->where('ip', $this->ip());

        return (clone $fromHere)->where('email', $email)->count() >= self::MAX_FAILURES_PER_ACCOUNT
            || $fromHere->count() >= self::MAX_FAILURES_PER_ADDRESS;
    }

    public function login(User $user): void
    {
        // A new session ID, so one planted before login is useless afterwards.
        $this->session->migrate(true);
        $this->session->remove('_csrf');
        $this->session->set('user_id', $user->id);
        $this->session->set('user_mark', self::mark($user));
        $this->actAs($user);
    }

    /** Treats this one request as coming from the user, without starting a session. */
    public function actAs(User $user): void
    {
        $this->user = $user;
        $this->loaded = true;
    }

    public function changePassword(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->update(['password' => password_hash($password, PASSWORD_DEFAULT)]);
    }

    public static function mark(User $user): string
    {
        return hash('sha256', $user->password);
    }

    public function logout(): void
    {
        $this->session->invalidate();
        $this->user = null;
        $this->loaded = true;
    }

    private function failures(): Builder
    {
        return $this->database->getConnection()->table('login_failures');
    }

    private function ip(): string
    {
        return (string) $this->request->getClientIp();
    }
}
