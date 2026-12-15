<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\C1Upload;
use App\Models\User;

class C1UploadPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRoleEnum(Role::Admin, Role::Kordes);
    }

    public function create(User $user): bool
    {
        return $user->hasRoleEnum(Role::Admin)
            || ($user->hasRoleEnum(Role::Kordes) && $user->desa_id !== null);
    }

    public function view(User $user, C1Upload $c1): bool
    {
        return $user->hasRoleEnum(Role::Admin)
            || ($user->hasRoleEnum(Role::Kordes) && $user->desa_id === $c1->desa_id);
    }
}
