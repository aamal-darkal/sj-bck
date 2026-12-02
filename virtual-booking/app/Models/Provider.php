<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * One independent provider hosted by the Virtual Booking Provider: its public look, the hash of its API
 * token and the password its staff log in with.
 */
#[Fillable(['slug', 'name', 'image', 'accent_color', 'token_hash', 'password'])]
#[Hidden(['token_hash', 'password', 'remember_token'])]
class Provider extends Authenticatable
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
