<?php

namespace App\Actions\Akun;

use App\Models\User;
use App\Services\AccountPhotoService;
use App\Services\ActivityLogger;
use Illuminate\Http\UploadedFile;

class UpdateKoordinatorAction
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly AccountPhotoService $photos,
    ) {}

    /** @param array{name: string, no_hp: string, tanggal_lahir?: ?string, foto?: ?UploadedFile, foto_ktp?: ?UploadedFile} $data */
    public function execute(User $target, array $data): User
    {
        $uploads = ['foto_path' => $data['foto'] ?? null, 'foto_ktp_path' => $data['foto_ktp'] ?? null];
        $oldPaths = ['foto_path' => $target->foto_path, 'foto_ktp_path' => $target->foto_ktp_path];

        return $this->photos->persistMany($uploads, $oldPaths, function (array $paths) use ($target, $data) {
            $target->fill([
                'name' => $data['name'],
                'tanggal_lahir' => array_key_exists('tanggal_lahir', $data) ? $data['tanggal_lahir'] : $target->tanggal_lahir,
                'foto_path' => $paths['foto_path'],
                'foto_ktp_path' => $paths['foto_ktp_path'],
                'no_hp' => $data['no_hp'],
                'username' => $data['no_hp'], // username koordinator = no HP
            ]);

            $changes = $target->getDirty();
            $target->save();

            if ($changes) {
                $this->logger->log(ActivityLogger::UPDATE, "Mengubah akun {$target->name}", $target, ['changes' => $changes]);
            }

            return $target;
        });
    }
}
