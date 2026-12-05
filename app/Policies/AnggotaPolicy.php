<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\User;
use App\Services\WilayahScope;

class AnggotaPolicy
{
    public function __construct(private readonly WilayahScope $scope) {}

    public function viewAny(User $actor): bool
    {
        return (bool) $actor->roleEnum()?->canInputAnggota();
    }

    public function view(User $actor, Anggota $anggota): bool
    {
        if ($anggota->user_id !== null && $anggota->user_id === $actor->id) {
            return true;
        }

        return $this->manage($actor, $anggota);
    }

    public function create(User $actor): bool
    {
        return $this->viewAny($actor);
    }

    /** Penginput dan koordinator di atasnya dalam wilayah yang sama. */
    public function update(User $actor, Anggota $anggota): bool
    {
        return $this->manage($actor, $anggota);
    }

    public function delete(User $actor, Anggota $anggota): bool
    {
        return $this->manage($actor, $anggota);
    }

    public function export(User $actor): bool
    {
        return $actor->can('export anggota');
    }

    private function manage(User $actor, Anggota $anggota): bool
    {
        $role = $actor->roleEnum();

        if (! $role?->canInputAnggota()) {
            return false;
        }

        if ($anggota->input_by === $actor->id) {
            return true;
        }

        // Korte hanya mengelola data yang ia input sendiri.
        if ($role === Role::Korte) {
            return false;
        }

        return $this->scope->coversLocation($actor, $anggota->kecamatan_id, $anggota->desa_id, $anggota->rt_id);
    }
}
