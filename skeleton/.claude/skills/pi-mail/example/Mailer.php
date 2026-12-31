<?php

declare(strict_types=1);

namespace App\Mail;

use PromptIgniter\App;
use PromptIgniter\View;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends plain-text emails written as templates in app/views/emails.
 *
 *     $mailer->send($user->email, 'Welcome', 'welcome', ['name' => $user->name]);
 *
 * Until MAILER_DSN is set, emails are saved in storage/mail so you can read them while developing.
 */
class Mailer
{
    public function __construct(private App $app, private View $view)
    {
    }

    /** @throws \Symfony\Component\Mailer\Exception\TransportExceptionInterface if it can't be sent */
    public function send(string $to, string $subject, string $template, array $data = []): void
    {
        $this->deliver((new Email())
            ->from(Address::create($this->app->config['mail']['from']))
            ->to(new Address($to))
            ->subject($subject)
            ->text($this->view->render("emails/$template.txt.twig", $data)));
    }

    protected function deliver(Email $email): void
    {
        $dsn = $this->app->config['mail']['dsn'];

        if ($dsn !== '') {
            Transport::fromDsn($dsn)->send($email);
        } elseif ($this->app->config['debug']) {
            $this->save($email);
        } else {
            throw new \RuntimeException('MAILER_DSN is not set, so this email was not sent.');
        }
    }

    private function save(Email $email): void
    {
        $folder = $this->app->root . '/storage/mail';
        if (!is_dir($folder)) {
            mkdir($folder, 0700, true);
        }

        file_put_contents(
            $folder . '/' . date('Y-m-d_His') . '_' . bin2hex(random_bytes(3)) . '.txt',
            "To: {$email->getTo()[0]->toString()}\nSubject: {$email->getSubject()}\n\n{$email->getTextBody()}",
        );
    }
}
