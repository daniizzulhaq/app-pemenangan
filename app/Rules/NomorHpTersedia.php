<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor HP (username koordinator) belum dipakai akun lain yang masih ada.
 * Akun yang sudah dihapus tidak dihitung: username-nya sudah dibebaskan.
 */
class NomorHpTersedia implements ValidationRule
{
    public function __construct(private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $pemilik = User::query()
            ->with('roles')
            ->where('username', $value)
            ->when($this->ignoreId, fn ($q) => $q->whereKeyNot($this->ignoreId))
            ->first();

        if (! $pemilik) {
            return;
        }

        $jabatan = $pemilik->roleEnum()?->shortLabel() ?? 'akun';
        $pesan = "Nomor HP sudah terdaftar sebagai akun lain: {$pemilik->name} ({$jabatan}).";

        if (! $pemilik->is_active) {
            $pesan .= ' Akun tersebut nonaktif; minta admin menghapusnya agar nomor ini bisa dipakai lagi.';
        }

        $fail($pesan);
    }
}
