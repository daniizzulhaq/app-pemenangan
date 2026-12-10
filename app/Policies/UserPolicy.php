<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Services\WilayahScope;

/**
 * Hak kelola akun (koordinator & anggota).
 */
class UserPolicy
{
    public function __construct(private readonly WilayahScope $scope) {}

    /** Bisa membuka menu kelola akun koordinator. */
    public function viewAny(User $actor): bool
    {
        return (bool) $actor->roleEnum()?->managesKoordinator();
    }

    /** Pembuatan akun koordinator hanya oleh admin dan korkab. */
    public function create(User $actor): bool
    {
        return (bool) $actor->roleEnum()?->creatableRoles();
    }

    public function view(User $actor, User $target): bool
    {
        return $this->manage($actor, $target);
    }

    public function update(User $actor, User $target): bool
    {
        return $this->manage($actor, $target);
    }

    /** Aktifkan / nonaktifkan akun. */
    public function toggleActive(User $actor, User $target): bool
    {
        return $this->manage($actor, $target);
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $this->manage($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $this->manage($actor, $target);
    }

    /**
     * Actor boleh mengelola target bila jabatannya lebih tinggi dan
     * target berada di wilayah cakupan actor.
     */
    private function manage(User $actor, User $target): bool
    {
        $actorRole = $actor->roleEnum();
        $targetRole = $target->roleEnum();

        if (! $actorRole || ! $targetRole || $actor->is($target) || ! $actorRole->isAbove($targetRole)) {
            return false;
        }

        if ($actorRole === Role::Korte) {
            return $target->parent_id === $actor->id;
        }

        return $this->scope->coversLocation($actor, $target->kecamatan_id, $target->desa_id, $target->rt_id);
    }
}
