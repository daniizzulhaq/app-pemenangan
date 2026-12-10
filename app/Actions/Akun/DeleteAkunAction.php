<?php

namespace App\Actions\Akun;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

class DeleteAkunAction
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function execute(User $akun): void
    {
        DB::transaction(function () use ($akun) {
            // Bebaskan username (nomor HP) agar bisa dipakai akun baru; no_hp asli tetap disimpan untuk riwayat.
            $akun->forceFill([
                'is_active' => false,
                'remember_token' => null,
                'username' => User::deletedUsername($akun->id),
            ])->save();
            $akun->delete();

            DB::table('sessions')->where('user_id', $akun->id)->delete();

            $this->logger->log(ActivityLogger::DELETE, "Menghapus akun {$akun->name}", $akun);
        });
    }
}
