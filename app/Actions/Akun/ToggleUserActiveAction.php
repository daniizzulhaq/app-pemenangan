<?php

namespace App\Actions\Akun;

use App\Models\User;
use App\Services\ActivityLogger;

class ToggleUserActiveAction
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function execute(User $target, bool $active): User
    {
        $target->update(['is_active' => $active]);

        if (! $active) {
            // Keluarkan dari semua sesi yang sedang aktif.
            $target->forceFill(['remember_token' => null])->saveQuietly();
        }

        $this->logger->log(
            $active ? ActivityLogger::ACTIVATE : ActivityLogger::DEACTIVATE,
            ($active ? 'Mengaktifkan' : 'Menonaktifkan')." akun {$target->name}",
            $target,
        );

        return $target;
    }
}
