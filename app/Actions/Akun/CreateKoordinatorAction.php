<?php

namespace App\Actions\Akun;

use App\Enums\Role;
use App\Models\User;
use App\Services\AccountPhotoService;
use App\Services\ActivityLogger;
use App\Services\WilayahScope;
use App\Support\PasswordGenerator;
use Illuminate\Http\UploadedFile;

class CreateKoordinatorAction
{
    public function __construct(
        private readonly WilayahScope $wilayah,
        private readonly ActivityLogger $logger,
        private readonly AccountPhotoService $photos,
    ) {}

    /**
     * @param  array{name: string, no_hp: string, role: string, kecamatan_id?: ?int, desa_id?: ?int, rt_id?: ?int, tanggal_lahir?: ?string, foto?: ?UploadedFile, foto_ktp?: ?UploadedFile}  $data
     * @return array{user: User, password: string}
     */
    public function execute(User $actor, array $data): array
    {
        $role = Role::from($data['role']);
        $password = PasswordGenerator::generate();

        $lokasi = match ($role->wilayahLevel()) {
            'rt' => $this->wilayah->resolve(null, null, (int) $data['rt_id']),
            'desa' => $this->wilayah->resolve(null, (int) $data['desa_id'], null),
            'kecamatan' => $this->wilayah->resolve((int) $data['kecamatan_id'], null, null),
            default => ['kecamatan_id' => null, 'desa_id' => null, 'rt_id' => null],
        };

        $uploads = ['foto_path' => $data['foto'] ?? null, 'foto_ktp_path' => $data['foto_ktp'] ?? null];

        $user = $this->photos->persistMany($uploads, [], function (array $paths) use ($actor, $data, $role, $password, $lokasi) {
            $user = User::create([
                'name' => $data['name'],
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'username' => $data['no_hp'],
                'no_hp' => $data['no_hp'],
                'password' => $password,
                'foto_path' => $paths['foto_path'],
                'foto_ktp_path' => $paths['foto_ktp_path'],
                'parent_id' => $actor->id,
                'must_change_password' => true,
                'is_active' => true,
                ...$lokasi,
            ]);

            $user->assignRole($role->value);

            $this->logger->log(
                ActivityLogger::CREATE,
                "Membuat akun {$role->shortLabel()} {$user->name}",
                $user,
                ['role' => $role->value, 'username' => $user->username],
            );

            return $user;
        });

        return ['user' => $user, 'password' => $password];
    }
}
