<?php

/**
 * Creates a new PromptIgniter app:  php create.php <folder> "<App name>"
 *
 * Copies skeleton/ into the folder, sets the name, installs packages and runs the tests.
 * It never overwrites a file: if anything is in the way, it stops before copying.
 */

declare(strict_types=1);

function stop(string $message): never
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

[, $target, $name] = $argv + [1 => '', 2 => ''];
if ($target === '' || trim($name) === '') {
    stop('Usage: php create.php <folder> "<App name>"');
}
if (PHP_VERSION_ID < 80300) {
    stop('PromptIgniter needs PHP 8.3 or newer. This is PHP ' . PHP_VERSION . '.');
}
if (!extension_loaded('pdo_sqlite')) {
    stop('PromptIgniter needs the pdo_sqlite PHP extension.');
}

$source = dirname(__DIR__, 2) . '/skeleton';
$files = [];
$skip = ['vendor', 'composer.lock', '.phpunit.cache', '.DS_Store', '.env'];
$iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
    fn (SplFileInfo $file): bool => !in_array($file->getFilename(), $skip, true)
        && (basename($file->getPath()) !== 'storage' || $file->getFilename() === '.gitkeep'),
));
foreach ($iterator as $file) {
    $files[] = substr($file->getPathname(), strlen($source) + 1);
}

$clashes = array_filter($files, fn (string $file): bool => file_exists("$target/$file"));
if ($clashes !== []) {
    stop("Nothing was copied, because these files already exist in $target:\n  " . implode("\n  ", $clashes));
}

foreach ($files as $file) {
    $folder = dirname("$target/$file");
    if (!is_dir($folder) && !mkdir($folder, 0777, true)) {
        stop("Could not create $folder");
    }
    if (!copy("$source/$file", "$target/$file")) {
        stop("Could not write $target/$file");
    }
}
chmod("$target/ignite", 0755);

$manifest = json_decode(file_get_contents("$target/igniter.json"), true, flags: JSON_THROW_ON_ERROR);
$manifest['name'] = trim($name);
file_put_contents(
    "$target/igniter.json",
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n",
);
echo 'Copied ' . count($files) . " files to $target\n";

chdir($target);
foreach (['composer install --no-interaction --no-progress', escapeshellarg(PHP_BINARY) . ' vendor/bin/phpunit'] as $command) {
    passthru($command, $status);
    if ($status !== 0) {
        stop("The files are in place, but this failed: $command");
    }
}

echo "\n$name is ready. Start it with: php ignite serve\n";
