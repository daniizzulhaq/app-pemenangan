<?php

namespace App\Actions\Anggota;

use App\Models\Anggota;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;

class DeleteAnggotaAction
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** Soft delete anggota dan nonaktifkan akun loginnya. */
    public function execute(Anggota $anggota): void
    {
        DB::transaction(function () use ($anggota) {
            $anggota->loadMissing('user')->user?->update(['is_active' => false, 'remember_token' => null]);
            $anggota->delete();

            $this->logger->log(ActivityLogger::DELETE, "Menghapus anggota {$anggota->nama}", $anggota, [
                'nik_masked' => $anggota->nik_masked,
            ]);
        });
    }
}
