<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Akun yang sudah dihapus sebelum perbaikan ini masih memegang username
 * (nomor HP), sehingga nomornya tidak bisa didaftarkan lagi. Bebaskan.
 * Nomor HP asli tetap tersimpan di kolom no_hp.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNotNull('deleted_at')
            ->where('username', 'not like', 'hapus-%')
            ->orderBy('id')
            ->each(fn ($user) => DB::table('users')->where('id', $user->id)->update(['username' => "hapus-{$user->id}"]));
    }

    public function down(): void
    {
        // Tidak dikembalikan: nomor yang sudah dibebaskan mungkin sudah dipakai akun baru.
    }
};
