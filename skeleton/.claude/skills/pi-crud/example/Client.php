<?php

declare(strict_types=1);

namespace App\Models;

use PromptIgniter\Model;

final class Client extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'notes'];
}
