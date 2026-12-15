<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class C1Upload extends Model
{
    protected $fillable = ['desa_id', 'rt_id', 'uploaded_by', 'foto_path', 'catatan'];

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->roleEnum()) {
            Role::Admin => $query,
            Role::Kordes => $user->desa_id
                ? $query->where('desa_id', $user->desa_id)
                : $query->whereRaw('1 = 0'),
            default => $query->whereRaw('1 = 0'),
        };
    }
}
