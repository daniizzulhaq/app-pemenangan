<?php

namespace App\Actions\Anggota;

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\WilayahScope;
use App\Support\PasswordGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Simpan data anggota sekaligus membuat akun login role "anggota".
 */
class CreateAnggotaAction
{
    public function __construct(
        private readonly WilayahScope $wilayah,
        private readonly ActivityLogger $logger,
    ) {}

    /**
     * @param  array{nik: string, nama: string, alamat: string, no_hp: ?string, kecamatan_id?: int, desa_id?: int, rt_id?: int, bank_ewallet?: ?string, no_rekening?: ?string, tanggal_lahir?: ?string, foto?: ?UploadedFile, foto_ktp?: ?UploadedFile}  $data
     * @return array{anggota: Anggota, user: User, password: string}
     */
    public function execute(User $actor, array $data): array
    {
        $lokasi = $this->wilayah->resolveAnggota($actor, $data);
        $password = PasswordGenerator::generate();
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

        try {
            return DB::transaction(function () use ($actor, $data, $lokasi, $password, $fotoPath, $fotoKtpPath) {
                $user = User::create([
                    'name' => $data['nama'],
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'username' => $data['nik'],
                    'no_hp' => $data['no_hp'] ?? null,
                    'password' => $password,
                    'parent_id' => $actor->id,
                    'must_change_password' => true,
                    'is_active' => true,
                    ...$lokasi,
                ]);
                $user->assignRole(Role::Anggota->value);

                $anggota = Anggota::create([
                    'user_id' => $user->id,
                    'nik' => $data['nik'],
                    'nama' => $data['nama'],
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                    'alamat' => $data['alamat'],
                    'no_rt' => $data['no_rt'] ?? null,
                    'no_rw' => $data['no_rw'] ?? null,
                    'no_tps' => $data['no_tps'] ?? null,
                    'no_hp' => $data['no_hp'] ?? null,
                    'bank_ewallet' => $data['bank_ewallet'] ?? null,
                    'no_rekening' => $data['no_rekening'] ?? null,
                    'input_by' => $actor->id,
                    'foto_path' => $fotoPath,
                    'foto_ktp_path' => $fotoKtpPath,
                    ...$lokasi,
                ]);

                $this->logger->log(ActivityLogger::CREATE, "Menambah anggota {$anggota->nama}", $anggota);

                return ['anggota' => $anggota, 'user' => $user, 'password' => $password];
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_filter([$fotoPath, $fotoKtpPath]));
            throw $exception;
        }
    }
}
