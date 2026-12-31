<?php

declare(strict_types=1);

namespace Tests;

use App\Auth\RequireLogin;
use App\Controllers\HomeController;
use App\Models\User;
use PromptIgniter\Router;

final class AuthTest extends TestCase
{
    use LogsIn;

    private const PASSWORD = 'correct horse battery';
    private const NEW_USER = [
        'name' => 'Ada',
        'email' => ' Ada@Example.com ',
        'password' => self::PASSWORD,
        'password_confirmation' => self::PASSWORD,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->router->guard(RequireLogin::class, function (Router $router): void {
            $router->get('/_test/private', [HomeController::class, 'show'], '_test.private');
        });
    }

    public function test_someone_can_register_and_is_logged_in(): void
    {
        $page = $this->submit('/register', self::NEW_USER);

        $this->assertSee('Welcome, Ada.', $page);
        $this->assertSee('Log out', $page);
        $user = User::query()->sole();
        self::assertSame('ada@example.com', $user->email);
        self::assertTrue(password_verify(self::PASSWORD, $user->password));
        self::assertArrayNotHasKey('password', $user->toArray());
    }

    public function test_registration_mistakes_are_explained(): void
    {
        $this->makeUser();

        $page = $this->submit('/register', ['password' => 'short'] + self::NEW_USER);
        $this->assertSee('The email has already been taken.', $page);
        $this->assertSee('The password field must be at least 12 characters.', $page);

        $long = str_repeat('é', 40);
        $page = $this->submit('/register', ['password' => $long, 'password_confirmation' => $long] + self::NEW_USER);
        $this->assertSee('The password is too long', $page);

        $page = $this->submit('/register', ['password_confirmation' => 'different'] + self::NEW_USER);
        $this->assertSee('confirmation does not match', $page);
        self::assertSame(1, User::query()->count());
    }

    public function test_logging_in_returns_to_the_page_they_wanted(): void
    {
        $this->makeUser();
        self::assertSame('/login', $this->get('/_test/private?tab=2')->headers->get('Location'));
        $before = $this->session->getId();

        $response = $this->post('/login', ['email' => 'ADA@example.com', 'password' => self::PASSWORD]);

        self::assertSame('/_test/private?tab=2', $response->headers->get('Location'));
        self::assertNotSame($before, $this->session->getId(), 'The session ID must change at login.');
        $this->assertStatus(200, $this->get('/_test/private'));
        $this->assertStatus(303, $this->get('/login'));
    }

    public function test_wrong_details_get_the_same_answer_whoever_they_are_for(): void
    {
        $this->makeUser();

        foreach (['ada@example.com', 'nobody@example.com'] as $email) {
            $page = $this->submit('/login', ['email' => $email, 'password' => 'wrong']);
            $this->assertSee("That email and password don't match.", $page);
        }
        $this->assertStatus(303, $this->get('/_test/private'));
    }

    public function test_guessing_is_stopped_even_if_the_next_guess_is_right(): void
    {
        $this->makeUser();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'ada@example.com', 'password' => 'wrong']);
        }

        $right = ['email' => 'ada@example.com', 'password' => self::PASSWORD];
        $this->assertSee('Too many attempts.', $this->submit('/login', $right));

        $this->app->database->getConnection()->table('login_failures')->update(['failed_at' => time() - 3600]);
        $this->assertSee('Log out', $this->submit('/login', $right));
    }

    public function test_logging_out(): void
    {
        $this->logIn();
        $this->assertStatus(200, $this->get('/_test/private'));

        $this->assertSee('You are logged out.', $this->submit('/logout'));
        $this->assertStatus(303, $this->get('/_test/private'));
    }

    public function test_each_request_checks_who_is_logged_in_afresh(): void
    {
        $this->logIn();
        $this->assertStatus(200, $this->get('/_test/private'));

        $this->session->remove('user_id');
        $this->assertStatus(303, $this->get('/_test/private'));

        $this->logIn($this->makeUser('bob@example.com'));
        $this->assertStatus(200, $this->get('/_test/private'));
    }

    public function test_changing_a_password_logs_out_other_sessions(): void
    {
        $user = $this->logIn();
        $this->assertStatus(200, $this->get('/_test/private'));

        $user->update(['password' => password_hash('a different password', PASSWORD_BCRYPT, ['cost' => 4])]);

        $this->assertStatus(303, $this->get('/_test/private'));
    }

    public function test_a_deleted_user_is_no_longer_logged_in(): void
    {
        $this->logIn()->delete();

        $this->assertStatus(303, $this->get('/_test/private'));
    }
}
