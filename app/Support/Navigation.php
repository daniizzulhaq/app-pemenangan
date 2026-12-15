<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\C1Upload;
use App\Models\User;

/**
 * Menu navigasi sesuai role (sidebar desktop & bottom nav mobile).
 */
class Navigation
{
    /**
     * @return list<array{label: string, route: string, icon: string, active: string, mobile: bool, primary?: bool}>
     */
    public static function items(User $user): array
    {
        if ($user->hasRoleEnum(Role::Anggota)) {
            return [
                ['label' => 'Data Saya', 'route' => 'profil', 'icon' => 'id', 'active' => 'profil', 'mobile' => true],
                ['label' => 'Ganti Password', 'route' => 'password.change', 'icon' => 'key', 'active' => 'password.change', 'mobile' => true],
            ];
        }

        $items = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'active' => 'dashboard', 'mobile' => true],
            ['label' => 'Data Anggota', 'route' => 'anggota.index', 'icon' => 'users', 'active' => 'anggota.index', 'mobile' => true],
        ];

        if ($user->can('create', Anggota::class)) {
            $items[] = ['label' => 'Registrasi Anggota', 'route' => 'anggota.create', 'icon' => 'plus', 'active' => 'anggota.create', 'mobile' => true, 'primary' => true];
        }

        if ($user->can('viewAny', C1Upload::class)) {
            $items[] = ['label' => 'Upload C1', 'route' => 'c1.index', 'icon' => 'upload', 'active' => 'c1.*', 'mobile' => false];
        }

        if ($user->can('viewAny', User::class)) {
            $items[] = ['label' => 'Kelola Akun', 'route' => 'akun.index', 'icon' => 'user-group', 'active' => 'akun.*', 'mobile' => true];
        }

        if ($user->can('manage wilayah')) {
            $items[] = ['label' => 'Master Wilayah', 'route' => 'admin.wilayah.kecamatan.index', 'icon' => 'map', 'active' => 'admin.wilayah.*', 'mobile' => false];
        }

        if ($user->can('view activity log')) {
            $items[] = ['label' => 'Log Aktivitas', 'route' => 'activity-log', 'icon' => 'clipboard', 'active' => 'activity-log', 'mobile' => false];
        }

        $items[] = ['label' => 'Ganti Password', 'route' => 'password.change', 'icon' => 'key', 'active' => 'password.change', 'mobile' => false];

        return $items;
    }
}
