<?php

namespace App\Actions\Anggota;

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

    /** @param array{nik: string, nama: string, alamat: string, no_hp: ?string, kecamatan_id?: int, desa_id?: int, rt_id?: ?int, bank_ewallet?: ?string, no_rekening?: ?string, tanggal_lahir?: ?string, foto?: ?UploadedFile, foto_ktp?: ?UploadedFile} $data */
    public function execute(User $actor, Anggota $anggota, array $data): Anggota
    {
        $lokasi = $this->wilayah->resolveAnggota($actor, $data, $anggota);
        $fotoPath = isset($data['foto']) ? $data['foto']->store('anggota', 'local') : null;
        if ($fotoPath === false) {
            throw new RuntimeException('Foto anggota gagal disimpan.');
        }
        $fotoKtpPath = isset($data['foto_ktp']) ? $data['foto_ktp']->store('anggota/ktp', 'local') : null;
        if ($fotoKtpPath === false) {
            if ($fotoPath) {
                Storage::disk('local')->delete($fotoPath);
            }
            throw new RuntimeException('Foto KTP gagal disimpan.');
        }
        $oldFotoPath = $anggota->foto_path;
        $oldFotoKtpPath = $anggota->foto_ktp_path;

        try {
            return DB::transaction(function () use ($anggota, $data, $lokasi, $fotoPath, $oldFotoPath, $fotoKtpPath, $oldFotoKtpPath) {
                $anggota->fill([
                    'nik' => $data['nik'],
                    'nama' => $data['nama'],
                    'tanggal_lahir' => array_key_exists('tanggal_lahir', $data) ? $data['tanggal_lahir'] : $anggota->tanggal_lahir,
                    'alamat' => $data['alamat'],
                    'no_rt' => array_key_exists('no_rt', $data) ? $data['no_rt'] : $anggota->no_rt,
                    'no_rw' => array_key_exists('no_rw', $data) ? $data['no_rw'] : $anggota->no_rw,
                    'no_tps' => array_key_exists('no_tps', $data) ? $data['no_tps'] : $anggota->no_tps,
                    'no_hp' => $data['no_hp'] ?? null,
                    'bank_ewallet' => $data['bank_ewallet'] ?? null,
                    'no_rekening' => $data['no_rekening'] ?? null,
                    ...$lokasi,
                ]);
                if ($fotoPath) {
                    $anggota->foto_path = $fotoPath;
                }
                if ($fotoKtpPath) {
                    $anggota->foto_ktp_path = $fotoKtpPath;
                }

                $changes = $anggota->getDirty();
                $anggota->save();

                // Sinkronkan akun login anggota.
                $anggota->loadMissing('user')->user?->update([
                    'name' => $anggota->nama,
                    'tanggal_lahir' => $anggota->tanggal_lahir,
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
                if ($fotoKtpPath && $oldFotoKtpPath) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($oldFotoKtpPath));
                }

                return $anggota;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$fotoPath, $fotoKtpPath]));
            throw $exception;
        }
    }
}
