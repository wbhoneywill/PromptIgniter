<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return fn (Builder $schema) => $schema->create('api_tokens', function (Blueprint $table): void {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('name');
    $table->string('token_hash')->unique();
    $table->integer('minute')->default(0);
    $table->integer('requests')->default(0);
    $table->timestamps();
});
