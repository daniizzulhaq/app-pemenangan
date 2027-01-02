<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    // Semua role tetap memakai permission guard web, termasuk saat login API.
    protected $guard_name = 'web';

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'name', 'username', 'no_hp', 'password', 'foto_path', 'foto_ktp_path', 'tanggal_lahir',
        'kecamatan_id', 'desa_id', 'rt_id', 'parent_id',
        'must_change_password', 'is_active', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    /**
     * Username pengganti untuk akun yang dihapus, supaya nomor HP/NIK-nya
     * bisa dipakai lagi oleh akun baru. Tidak mungkin dipakai login (bukan angka).
     */
    public static function deletedUsername(int $id): string
    {
        return "hapus-{$id}";
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'tanggal_lahir' => 'date',
        ];
    }

    // ---------------------------------------------------------------
    // Relasi
    // ---------------------------------------------------------------

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function desa(): BelongsTo
    {
        return $this->belongsTo(Desa::class);
    }

    public function rt(): BelongsTo
    {
        return $this->belongsTo(Rt::class);
    }

    /** User yang membuat akun ini. */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id')->withTrashed();
    }

    /** Akun-akun yang dibuat oleh user ini. */
    public function children(): HasMany
    {
        return $this->hasMany(User::class, 'parent_id');
    }

    /** Data anggota milik akun ini (khusus role anggota). */
    public function anggota(): HasOne
    {
        return $this->hasOne(Anggota::class);
    }

    /** Data anggota yang diinput oleh koordinator ini. */
    public function inputAnggotas(): HasMany
    {
        return $this->hasMany(Anggota::class, 'input_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    // ---------------------------------------------------------------
    // Scope
    // ---------------------------------------------------------------

    /**
     * Akun yang boleh dilihat oleh $user: wilayahnya dan wilayah di bawahnya.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->roleEnum()) {
            Role::Admin, Role::Korkab => $query,
            Role::Korcam => $query->where('users.kecamatan_id', $user->kecamatan_id),
            Role::Kordes => $query->where('users.desa_id', $user->desa_id),
            Role::Korte => $query->where(fn (Builder $q) => $q
                ->where('users.parent_id', $user->id)
                ->orWhere('users.id', $user->id)),
            default => $query->where('users.id', $user->id),
        };
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** @param Role|list<Role> $roles */
    public function scopeWithRole(Builder $query, Role|array $roles): Builder
    {
        $names = array_map(fn (Role $r) => $r->value, is_array($roles) ? $roles : [$roles]);

        return $query->role($names);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $query->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('name', 'like', "%{$term}%")
            ->orWhere('username', 'like', "%{$term}%")
            ->orWhere('no_hp', 'like', "%{$term}%")));
    }

    // ---------------------------------------------------------------
    // Helper
    // ---------------------------------------------------------------

    /**
     * Role utama user sebagai enum. Memakai relasi roles yang sudah di-load
     * (cache per instance) sehingga aman dipanggil berulang.
     */
    public function roleEnum(): ?Role
    {
        if (! $this->relationLoaded('roles')) {
            $this->load('roles');
        }

        $name = $this->roles->first()?->name;

        return $name ? Role::tryFrom($name) : null;
    }

    public function hasRoleEnum(Role ...$roles): bool
    {
        return in_array($this->roleEnum(), $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->roleEnum() === Role::Admin;
    }

    public function isKoordinator(): bool
    {
        return (bool) $this->roleEnum()?->isKoordinator();
    }

    /** Nama wilayah terdalam yang dimiliki user, mis. "RT 01 / RW 02, Desa X, Kec. Y". */
    public function wilayahLabel(): string
    {
        $parts = array_filter([
            $this->rt?->nama,
            $this->desa ? 'Desa '.$this->desa->nama : null,
            $this->kecamatan ? 'Kec. '.$this->kecamatan->nama : null,
        ]);

        return $parts ? implode(', ', $parts) : 'Kabupaten Pemalang';
    }
}
