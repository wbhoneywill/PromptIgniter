<?php

declare(strict_types=1);

namespace PromptIgniter;

use Illuminate\Database\Capsule\Manager as Database;
use Illuminate\Database\Schema\Blueprint;

/** Runs each file in app/migrations once, in filename order. */
final class Migrator
{
    public function __construct(private Database $database, private string $directory)
    {
    }

    /** @return list<string> the migrations that ran */
    public function run(): array
    {
        $connection = $this->database->getConnection();
        $schema = $connection->getSchemaBuilder();

        if (!$schema->hasTable('migrations')) {
            $schema->create('migrations', fn (Blueprint $table) => $table->string('name')->primary());
        }

        $done = $connection->table('migrations')->pluck('name')->all();
        $ran = [];

        // SQLite changes some columns by rebuilding the whole table, which it refuses to do while other
        // tables link to it. So link checks are off while migrating, and every link is checked before saving.
        $schema->disableForeignKeyConstraints();
        try {
            foreach (glob($this->directory . '/*.php') ?: [] as $file) {
                $name = basename($file, '.php');
                if (in_array($name, $done, true)) {
                    continue;
                }

                $connection->transaction(function () use ($connection, $schema, $file, $name): void {
                    (require $file)($schema);
                    $broken = $connection->select('PRAGMA foreign_key_check');
                    if ($broken !== []) {
                        throw new \RuntimeException("$name would leave broken links in the '{$broken[0]->table}' table, so it was undone.");
                    }
                    $connection->table('migrations')->insert(['name' => $name]);
                });
                $ran[] = $name;
            }
        } finally {
            $schema->enableForeignKeyConstraints();
        }

        return $ran;
    }
}
