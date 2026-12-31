<?php

declare(strict_types=1);

namespace PromptIgniter;

/** Looks for settings that would make an app unsafe or broken online. */
final class ReadyCheck
{
    public function __construct(private App $app)
    {
    }

    /** @return list<string> */
    public function problems(): array
    {
        $config = $this->app->config;
        $problems = [];

        if ($config['debug']) {
            $problems[] = 'APP_DEBUG is on, which shows visitors the code behind any error. Remove it.';
        }
        if (!str_starts_with($config['url'], 'https://')) {
            $problems[] = "APP_URL is {$config['url']}. Set it to the site's public https:// address.";
        }
        if (!is_writable($this->app->root . '/storage')) {
            $problems[] = 'The storage folder is not writable, so data and logins cannot be saved.';
        }
        if (isset($config['mail']) && $config['mail']['dsn'] === '') {
            $problems[] = 'MAILER_DSN is not set, so emails cannot be sent.';
        }

        $pending = (new Migrator($this->app->database, $this->app->root . '/app/migrations'))->pending();
        if ($pending !== []) {
            $problems[] = 'Migrations have not run: ' . implode(', ', $pending) . '. Run php ignite migrate.';
        }

        return $problems;
    }
}
