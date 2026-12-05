<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kecamatan extends Model
{
    use HasFactory;

    protected $fillable = ['nama'];

    public function desas(): HasMany
    {
        return $this->hasMany(Desa::class);
    }

    public function anggotas(): HasMany
    {
        return $this->hasMany(Anggota::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
