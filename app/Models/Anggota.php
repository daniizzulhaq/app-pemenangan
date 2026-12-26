<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Anggota extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id', 'nik', 'nama', 'alamat', 'no_rt', 'no_rw', 'no_tps', 'no_hp', 'bank_ewallet', 'no_rekening', 'foto_path', 'foto_ktp_path', 'tanggal_lahir',
        'kecamatan_id', 'desa_id', 'rt_id', 'input_by',
    ];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date'];
    }

    // ---------------------------------------------------------------
    // Relasi
    // ---------------------------------------------------------------

    /** Akun login anggota. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Koordinator yang menginput. */
    public function inputBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input_by')->withTrashed();
    }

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

    // ---------------------------------------------------------------
    // Scope
    // ---------------------------------------------------------------

    /**
     * Data anggota yang boleh dilihat oleh $user.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->roleEnum()) {
            Role::Admin, Role::Korkab => $query,
            Role::Korcam => $query->where('anggotas.kecamatan_id', $user->kecamatan_id),
            Role::Kordes => $query->where('anggotas.desa_id', $user->desa_id),
            Role::Korte => $query->where('anggotas.input_by', $user->id),
            Role::Anggota => $query->where('anggotas.user_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /** Cari berdasarkan nama, NIK, no HP, desa, atau kecamatan. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $query->when($term !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('anggotas.nama', 'like', "%{$term}%")
            ->orWhere('anggotas.nik', 'like', "{$term}%")
            ->orWhere('anggotas.no_hp', 'like', "%{$term}%")
            ->orWhereHas('desa', fn (Builder $q) => $q->where('nama', 'like', "%{$term}%"))
            ->orWhereHas('kecamatan', fn (Builder $q) => $q->where('nama', 'like', "%{$term}%"))));
    }

    /**
     * Filter wilayah: ['kecamatan_id' => .., 'desa_id' => .., 'rt_id' => .., 'no_tps' => ..].
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilterWilayah(Builder $query, array $filters): Builder
    {
        foreach (['kecamatan_id', 'desa_id', 'rt_id'] as $column) {
            $query->when($filters[$column] ?? null, fn (Builder $q, $id) => $q->where("anggotas.{$column}", $id));
        }

        return $query->when(isset($filters['no_tps']) && $filters['no_tps'] !== '',
            fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('anggotas.no_tps', $filters['no_tps'])
                ->orWhere(fn (Builder $q) => $q->whereNull('anggotas.no_tps')
                    ->whereHas('rt', fn (Builder $q) => $q->where('no_tps', $filters['no_tps'])))));
    }

    public function scopeInputToday(Builder $query): Builder
    {
        return $query->where('anggotas.created_at', '>=', now()->startOfDay());
    }

    public function scopeInputThisWeek(Builder $query): Builder
    {
        return $query->where('anggotas.created_at', '>=', now()->startOfWeek());
    }

    // ---------------------------------------------------------------
    // Accessor
    // ---------------------------------------------------------------

    /** TPS khusus anggota, atau TPS dari master RT/RW jika belum diisi. */
    protected function tps(): Attribute
    {
        return Attribute::get(fn () => $this->no_tps ?? $this->rt?->no_tps);
    }

    /** NIK tersensor untuk tabel daftar: 3315xxxxxxxx0012. */
    protected function nikMasked(): Attribute
    {
        return Attribute::get(fn () => substr($this->nik, 0, 4).str_repeat('x', 8).substr($this->nik, -4));
    }

    public function wilayahLabel(): string
    {
        return implode(', ', array_filter([
            $this->rt?->nama,
            $this->desa ? 'Desa '.$this->desa->nama : null,
            $this->kecamatan ? 'Kec. '.$this->kecamatan->nama : null,
        ]));
    }
}
