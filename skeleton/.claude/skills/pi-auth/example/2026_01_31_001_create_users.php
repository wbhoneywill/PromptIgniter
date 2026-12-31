<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return function (Builder $schema): void {
    $schema->create('users', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->string('password');
        $table->timestamps();
    });

    // Failed logins, used to slow down password guessing.
    $schema->create('login_failures', function (Blueprint $table): void {
        $table->id();
        $table->string('email');
        $table->string('ip', 45)->index();
        $table->integer('failed_at')->index();
    });
};
