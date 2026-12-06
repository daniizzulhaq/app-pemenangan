<?php

namespace App\Rules;

use App\Models\Anggota;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * NIK harus unik (termasuk data yang sudah dihapus). Bila sudah ada, sebutkan
 * siapa yang menginput dan di wilayah mana.
 */
class UniqueNik implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $existing = Anggota::withTrashed()
            ->with(['inputBy:id,name', 'kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama'])
            ->where('nik', $value)
            ->when($this->ignoreId, fn ($q) => $q->whereKeyNot($this->ignoreId))
            ->first();

        if (! $existing) {
            return;
        }

        $penginput = $existing->inputBy?->name ?? 'koordinator lain';
        $wilayah = $existing->desa
            ? $existing->desa->nama.($existing->rt ? ' / '.$existing->rt->nama : '')
            : ($existing->kecamatan?->nama ?? '-');
        $catatan = $existing->trashed() ? ' (data sudah dihapus, hubungi admin untuk memulihkan)' : '';

        $fail("NIK sudah terdaftar, diinput oleh {$penginput} - {$wilayah}{$catatan}");
    }
}
