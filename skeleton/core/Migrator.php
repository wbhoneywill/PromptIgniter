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

        foreach (glob($this->directory . '/*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            if (in_array($name, $done, true)) {
                continue;
            }

            $connection->transaction(function () use ($connection, $schema, $file, $name): void {
                (require $file)($schema);
                $connection->table('migrations')->insert(['name' => $name]);
            });
            $ran[] = $name;
        }

        return $ran;
    }
}
