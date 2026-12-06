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
     * @param  array{nik: string, nama: string, alamat: string, no_hp: ?string, rt_id: int, no_rekening?: ?string, foto?: ?UploadedFile}  $data
     * @return array{anggota: Anggota, user: User, password: string}
     */
    public function execute(User $actor, array $data): array
    {
        // Korte: wilayah selalu mengikuti akunnya.
        $rtId = $actor->hasRoleEnum(Role::Korte) ? $actor->rt_id : (int) $data['rt_id'];
        $lokasi = $this->wilayah->resolve(null, null, $rtId);
        $password = PasswordGenerator::generate();
        $fotoPath = isset($data['foto']) ? $data['foto']->store('anggota', 'local') : null;
        if ($fotoPath === false) {
            throw new RuntimeException('Foto anggota gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($actor, $data, $lokasi, $password, $fotoPath) {
                $user = User::create([
                    'name' => $data['nama'],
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
                    'alamat' => $data['alamat'],
                    'no_hp' => $data['no_hp'] ?? null,
                    'no_rekening' => $data['no_rekening'] ?? null,
                    'input_by' => $actor->id,
                    'foto_path' => $fotoPath,
                    ...$lokasi,
                ]);

                $this->logger->log(ActivityLogger::CREATE, "Menambah anggota {$anggota->nama}", $anggota);

                return ['anggota' => $anggota, 'user' => $user, 'password' => $password];
            });
        } catch (Throwable $exception) {
            if ($fotoPath) {
                Storage::disk('local')->delete($fotoPath);
            }
            throw $exception;
        }
    }
}
