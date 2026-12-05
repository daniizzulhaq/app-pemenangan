<?php

namespace App\Actions\Akun;

use App\Models\User;
use App\Services\ActivityLogger;

class UpdateKoordinatorAction
{
    public function __construct(private readonly ActivityLogger $logger) {}

    /** @param array{name: string, no_hp: string} $data */
    public function execute(User $target, array $data): User
    {
        $target->fill([
            'name' => $data['name'],
            'no_hp' => $data['no_hp'],
            'username' => $data['no_hp'], // username koordinator = no HP
        ]);

        $changes = $target->getDirty();
        $target->save();

        if ($changes) {
            $this->logger->log(ActivityLogger::UPDATE, "Mengubah akun {$target->name}", $target, ['changes' => $changes]);
        }

        return $target;
    }
}
