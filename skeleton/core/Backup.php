<?php

declare(strict_types=1);

namespace PromptIgniter;

/** Takes a complete copy of the database, which is safe to do while people are using the app. */
final class Backup
{
    private const KEEP = 14;

    private string $folder;

    public function __construct(private App $app, ?string $folder = null)
    {
        $this->folder = $folder ?? $app->root . '/storage/backups';
    }

    /** @return string the new file */
    public function run(): string
    {
        if (!is_dir($this->folder)) {
            mkdir($this->folder, 0700, true);
        }

        $file = $this->folder . '/' . date('Y-m-d_His') . '.sqlite';
        $this->app->database->getConnection()->statement('VACUUM INTO ?', [$file]);

        // The names are dates, so alphabetical order is age order.
        foreach (array_slice(glob($this->folder . '/*.sqlite') ?: [], 0, -self::KEEP) as $old) {
            unlink($old);
        }

        return $file;
    }
}
