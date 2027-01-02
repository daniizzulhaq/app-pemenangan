<?php

namespace App\Support;

use App\Models\Anggota;
use App\Models\C1Upload;
use App\Models\User;

final class MobileData
{
    public static function user(User $user): array
    {
        $user->loadMissing(['roles', 'kecamatan', 'desa', 'rt']);
        $actor = request()->user();

        return [
            ...$user->only(['id', 'name', 'username', 'no_hp', 'is_active', 'must_change_password', 'kecamatan_id', 'desa_id', 'rt_id']),
            'tanggal_lahir' => $user->tanggal_lahir?->format('Y-m-d'),
            'role' => $user->roleEnum()?->value,
            'role_label' => $user->roleEnum()?->label(),
            'wilayah' => $user->wilayahLabel(),
            'foto_url' => $user->foto_path ? '/akun/'.$user->id.'/foto?v='.rawurlencode(basename($user->foto_path)) : null,
            'foto_ktp_url' => $user->foto_ktp_path ? '/akun/'.$user->id.'/foto-ktp?v='.rawurlencode(basename($user->foto_ktp_path)) : null,
            'total_input' => $user->total_input ?? $user->input_anggotas_count ?? 0,
            'permissions' => [
                'anggota' => $user->can('viewAny', Anggota::class),
                'akun' => $user->can('viewAny', User::class),
                'c1' => $user->can('viewAny', C1Upload::class),
                'wilayah' => $user->can('manage wilayah'),
                'log' => $user->can('view activity log'),
                'export' => $user->can('export anggota'),
            ],
            'creatable_roles' => array_map(fn ($r) => ['value' => $r->value, 'label' => $r->label()], $user->roleEnum()?->creatableRoles() ?? []),
            'can_update' => $actor?->can('update', $user) ?? false,
            'can_delete' => $actor?->can('delete', $user) ?? false,
        ];
    }

    public static function anggota(Anggota $anggota): array
    {
        $anggota->loadMissing(['kecamatan', 'desa', 'rt', 'inputBy', 'user']);

        return [
            ...$anggota->only(['id', 'nik', 'nama', 'alamat', 'no_rt', 'no_rw', 'no_tps', 'no_hp', 'bank_ewallet', 'no_rekening', 'kecamatan_id', 'desa_id', 'rt_id']),
            'tanggal_lahir' => $anggota->tanggal_lahir?->format('Y-m-d'),
            'tps' => $anggota->tps,
            'nik_masked' => $anggota->nik_masked,
            'wilayah' => $anggota->wilayahLabel(),
            'input_by_name' => $anggota->inputBy?->name,
            'foto_url' => $anggota->foto_path ? '/anggota/'.$anggota->id.'/foto?v='.rawurlencode(basename($anggota->foto_path)) : null,
            'foto_ktp_url' => $anggota->foto_ktp_path ? '/anggota/'.$anggota->id.'/foto-ktp?v='.rawurlencode(basename($anggota->foto_ktp_path)) : null,
            'created_at' => $anggota->created_at?->toIso8601String(),
            'can_update' => request()->user()?->can('update', $anggota) ?? false,
            'can_delete' => request()->user()?->can('delete', $anggota) ?? false,
        ];
    }

    public static function page($paginator, callable $map): array
    {
        return [
            'data' => $paginator->getCollection()->map($map)->values(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ];
    }
}
