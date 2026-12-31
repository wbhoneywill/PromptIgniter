<?php

declare(strict_types=1);

namespace Tests;

final class PasswordResetTest extends TestCase
{
    use LogsIn;

    private const NEW = ['password' => 'a brand new password', 'password_confirmation' => 'a brand new password'];

    protected function setUp(): void
    {
        parent::setUp();
        FakeMailer::use($this->app->container);
    }

    public function test_a_forgotten_password_can_be_replaced_once(): void
    {
        $user = $this->makeUser();
        $user->update(['name' => "Ada O'Neil"]);
        $path = $this->askForLink();

        $email = FakeMailer::$sent[0];
        self::assertSame('ada@example.com', $email->getTo()[0]->getAddress());
        self::assertStringContainsString("Hello Ada O'Neil,", (string) $email->getTextBody());

        $this->assertSee('must be at least 12 characters', $this->submit($path, ['password' => 'short', 'password_confirmation' => 'short']));
        $this->assertSee('Password changed.', $this->submit($path, self::NEW));
        self::assertTrue(password_verify(self::NEW['password'], $user->refresh()->password));

        $this->assertStatus(410, $this->get($path));
        $this->assertStatus(410, $this->post($path, self::NEW));
    }

    public function test_the_answer_does_not_reveal_who_has_an_account(): void
    {
        $page = $this->submit('/forgot-password', ['email' => 'nobody@example.com']);

        $this->assertSee('If that address has an account', $page);
        self::assertSame([], FakeMailer::$sent);
    }

    public function test_asking_repeatedly_sends_one_email(): void
    {
        $this->makeUser();
        $this->askForLink();
        $this->submit('/forgot-password', ['email' => 'ada@example.com']);

        self::assertCount(1, FakeMailer::$sent);
    }

    public function test_links_stop_working_after_an_hour(): void
    {
        $this->makeUser();
        $path = $this->askForLink();
        $this->assertStatus(200, $this->get($path));

        $this->app->database->getConnection()->table('password_resets')->update(['sent_at' => time() - 3601]);

        $this->assertStatus(410, $this->get($path));
        $this->assertStatus(410, $this->post($path, self::NEW));
    }

    private function askForLink(): string
    {
        $this->assertSee('a link is on its way', $this->submit('/forgot-password', ['email' => 'Ada@example.com']));
        preg_match('#http://localhost(/reset-password/\S+)#', (string) FakeMailer::$sent[0]->getTextBody(), $match);

        return $match[1];
    }
}
