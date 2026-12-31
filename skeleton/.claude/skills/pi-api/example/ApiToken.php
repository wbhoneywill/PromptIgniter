<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use PromptIgniter\Model;

final class ApiToken extends Model
{
    protected $fillable = ['name', 'token_hash', 'minute', 'requests'];
    protected $hidden = ['token_hash'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
