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

    /** @param array{name: string, no_hp: string, tanggal_lahir?: ?string, foto?: ?UploadedFile} $data */
    public function execute(User $target, array $data): User
    {
        return $this->photos->persist($data['foto'] ?? null, $target->foto_path, function (?string $path) use ($target, $data) {
            $target->fill([
                'name' => $data['name'],
                'tanggal_lahir' => array_key_exists('tanggal_lahir', $data) ? $data['tanggal_lahir'] : $target->tanggal_lahir,
                'foto_path' => $path,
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
