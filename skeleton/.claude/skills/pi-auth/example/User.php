<?php

declare(strict_types=1);

namespace App\Models;

use PromptIgniter\Model;

final class User extends Model
{
    protected $fillable = ['name', 'email', 'password'];

    /** Keeps the password hash out of JSON. */
    protected $hidden = ['password'];
}
