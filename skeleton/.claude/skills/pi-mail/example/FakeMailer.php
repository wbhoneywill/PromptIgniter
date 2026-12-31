<?php

declare(strict_types=1);

namespace Tests;

use App\Mail\Mailer;
use Illuminate\Container\Container;
use Symfony\Component\Mime\Email;

/** Collects emails instead of sending them. Call FakeMailer::use($this->app->container) in setUp(). */
final class FakeMailer extends Mailer
{
    /** @var list<Email> */
    public static array $sent = [];

    public static function use(Container $container): void
    {
        self::$sent = [];
        $container->bind(Mailer::class, self::class);
    }

    protected function deliver(Email $email): void
    {
        self::$sent[] = $email;
    }
}
