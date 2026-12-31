<?php

declare(strict_types=1);

namespace Tests;

use App\Auth\Auth;
use App\Models\User;

/** For tests of pages behind a login: `use LogsIn;` then `$this->logIn();`. */
trait LogsIn
{
    protected function makeUser(string $email = 'ada@example.com', string $password = 'correct horse battery'): User
    {
        return User::query()->create([
            'name' => 'Ada',
            'email' => $email,
            'password' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]),
        ]);
    }

    /** Later requests in the test come from this user. */
    protected function logIn(?User $user = null): User
    {
        $user ??= $this->makeUser();
        $this->session->set('user_id', $user->id);
        $this->session->set('user_mark', Auth::mark($user));

        return $user;
    }
}
