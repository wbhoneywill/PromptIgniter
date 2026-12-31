<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $status ?> · <?= $e($message) ?></title>
<link rel="stylesheet" href="/css/app.css">
<main class="wrap">
    <p class="eyebrow"><?= $status ?></p>
    <h1><?= $e($message) ?></h1>
    <?php if ($trace !== null): ?>
        <pre><?= $e($trace) ?></pre>
    <?php else: ?>
        <p><a href="/">Back to the home page</a></p>
    <?php endif ?>
</main>
</html>
