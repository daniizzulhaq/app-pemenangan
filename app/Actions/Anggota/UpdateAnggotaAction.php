<?php

namespace App\Actions\Anggota;

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\WilayahScope;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UpdateAnggotaAction
{
    public function __construct(
        private readonly WilayahScope $wilayah,
        private readonly ActivityLogger $logger,
    ) {}

    /** @param array{nik: string, nama: string, alamat: string, no_hp: ?string, rt_id?: ?int, no_rekening?: ?string, foto?: ?UploadedFile} $data */
    public function execute(User $actor, Anggota $anggota, array $data): Anggota
    {
        $rtId = $actor->hasRoleEnum(Role::Korte) || empty($data['rt_id']) ? $anggota->rt_id : (int) $data['rt_id'];
        $lokasi = $this->wilayah->resolve(null, null, $rtId);
        $fotoPath = isset($data['foto']) ? $data['foto']->store('anggota', 'local') : null;
        if ($fotoPath === false) {
            throw new RuntimeException('Foto anggota gagal disimpan.');
        }
        $oldFotoPath = $anggota->foto_path;

        try {
            return DB::transaction(function () use ($anggota, $data, $lokasi, $fotoPath, $oldFotoPath) {
                $anggota->fill([
                    'nik' => $data['nik'],
                    'nama' => $data['nama'],
                    'alamat' => $data['alamat'],
                    'no_hp' => $data['no_hp'] ?? null,
                    'no_rekening' => $data['no_rekening'] ?? null,
                    ...$lokasi,
                ]);
                if ($fotoPath) {
                    $anggota->foto_path = $fotoPath;
                }

                $changes = $anggota->getDirty();
                $anggota->save();

                // Sinkronkan akun login anggota.
                $anggota->loadMissing('user')->user?->update([
                    'name' => $anggota->nama,
                    'username' => $anggota->nik,
                    'no_hp' => $anggota->no_hp,
                    ...$lokasi,
                ]);

                if ($changes) {
                    $this->logger->log(ActivityLogger::UPDATE, "Mengubah anggota {$anggota->nama}", $anggota, ['changes' => $changes]);
                }

                if ($fotoPath && $oldFotoPath) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($oldFotoPath));
                }

                return $anggota;
            });
        } catch (Throwable $exception) {
            if ($fotoPath) {
                Storage::disk('local')->delete($fotoPath);
            }
            throw $exception;
        }
    }
}
