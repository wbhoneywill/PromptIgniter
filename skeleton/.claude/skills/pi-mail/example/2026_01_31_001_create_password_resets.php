<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return fn (Builder $schema) => $schema->create('password_resets', function (Blueprint $table): void {
    $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
    $table->string('token_hash')->unique();
    $table->integer('sent_at');
});
