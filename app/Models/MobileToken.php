<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MobileToken extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'password_fingerprint', 'expires_at'];

    protected $hidden = ['token_hash', 'password_fingerprint'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
