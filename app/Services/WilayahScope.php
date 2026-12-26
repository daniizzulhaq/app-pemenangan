<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Menentukan wilayah mana saja yang berada dalam cakupan seorang user.
 * Dipakai untuk dropdown berjenjang dan validasi pilihan wilayah.
 */
class WilayahScope
{
    public function isGlobal(User $user): bool
    {
        return $user->hasRoleEnum(Role::Admin, Role::Korkab);
    }

    /** @return Collection<int, Kecamatan> */
    public function kecamatans(User $user): Collection
    {
        return Kecamatan::query()
            ->when(! $this->isGlobal($user), fn ($q) => $q->whereKey($user->kecamatan_id))
            ->orderBy('nama')
            ->get(['id', 'nama']);
    }

    /** @return Collection<int, Desa> */
    public function desas(User $user, ?int $kecamatanId): Collection
    {
        if (! $kecamatanId || ! $this->allowsKecamatan($user, $kecamatanId)) {
            return collect();
        }

        return Desa::query()
            ->where('kecamatan_id', $kecamatanId)
            ->when($user->desa_id && ! $this->isGlobal($user), fn ($q) => $q->whereKey($user->desa_id))
            ->orderBy('nama')
            ->get(['id', 'kecamatan_id', 'nama']);
    }

    /** @return Collection<int, Rt> */
    public function rts(User $user, ?int $desaId): Collection
    {
        if (! $desaId || ! $this->allowsDesa($user, $desaId)) {
            return collect();
        }

        return Rt::query()
            ->where('desa_id', $desaId)
            ->when($user->rt_id && ! $this->isGlobal($user), fn ($q) => $q->whereKey($user->rt_id))
            ->orderBy('nama')
            ->get(['id', 'desa_id', 'nama']);
    }

    public function allowsKecamatan(User $user, int $kecamatanId): bool
    {
        return $this->isGlobal($user) || $user->kecamatan_id === $kecamatanId;
    }

    /** Nomor TPS master dan isian anggota yang berada dalam cakupan akun dan filter wilayah. */
    public function tpsNumbers(User $user, array $filters = []): Collection
    {
        unset($filters['no_tps']);
        $global = $this->isGlobal($user);
        $rts = Rt::query()
            ->whereHas('desa', fn ($q) => $q
                ->when(! $global, fn ($q) => $q->where('kecamatan_id', $user->kecamatan_id))
                ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->where('kecamatan_id', $id)))
            ->when(! $global && $user->desa_id, fn ($q) => $q->where('desa_id', $user->desa_id))
            ->when(! $global && $user->rt_id, fn ($q) => $q->whereKey($user->rt_id))
            ->when($filters['desa_id'] ?? null, fn ($q, $id) => $q->where('desa_id', $id))
            ->when($filters['rt_id'] ?? null, fn ($q, $id) => $q->whereKey($id))
            ->whereNotNull('no_tps')->distinct()->pluck('no_tps');

        $manual = Anggota::query()->visibleTo($user)->filterWilayah($filters)
            ->whereNotNull('no_tps')->distinct()->pluck('no_tps');

        return $rts->merge($manual)->uniqueStrict()->sort(SORT_NATURAL)->values();
    }

    public function allowsDesa(User $user, int $desaId): bool
    {
        if ($this->isGlobal($user)) {
            return true;
        }

        if ($user->desa_id) {
            return $user->desa_id === $desaId;
        }

        return Desa::whereKey($desaId)->where('kecamatan_id', $user->kecamatan_id)->exists();
    }

    public function allowsRt(User $user, Rt $rt): bool
    {
        if ($this->isGlobal($user)) {
            return true;
        }

        return match ($user->roleEnum()) {
            Role::Korcam => $rt->desa()->value('kecamatan_id') === $user->kecamatan_id,
            Role::Kordes => $rt->desa_id === $user->desa_id,
            Role::Korte => $rt->id === $user->rt_id,
            default => false,
        };
    }

    /**
     * Apakah sebuah lokasi (kecamatan/desa/rt) berada dalam cakupan $user.
     * Dipakai policy tanpa query tambahan.
     */
    public function coversLocation(User $user, ?int $kecamatanId, ?int $desaId, ?int $rtId): bool
    {
        return match ($user->roleEnum()) {
            Role::Admin, Role::Korkab => true,
            Role::Korcam => $kecamatanId !== null && $kecamatanId === $user->kecamatan_id,
            Role::Kordes => $desaId !== null && $desaId === $user->desa_id,
            Role::Korte => $rtId !== null && $rtId === $user->rt_id,
            default => false,
        };
    }

    /**
     * Lengkapi id wilayah induk dari wilayah terdalam yang dipilih.
     *
     * @return array{kecamatan_id: ?int, desa_id: ?int, rt_id: ?int}
     */
    public function resolve(?int $kecamatanId, ?int $desaId, ?int $rtId): array
    {
        if ($rtId) {
            $rt = Rt::with('desa:id,kecamatan_id')->findOrFail($rtId);

            return ['kecamatan_id' => $rt->desa->kecamatan_id, 'desa_id' => $rt->desa_id, 'rt_id' => $rt->id];
        }

        if ($desaId) {
            $desa = Desa::findOrFail($desaId);

            return ['kecamatan_id' => $desa->kecamatan_id, 'desa_id' => $desa->id, 'rt_id' => null];
        }

        return ['kecamatan_id' => $kecamatanId, 'desa_id' => null, 'rt_id' => null];
    }

    /**
     * Input bertahap: Korkab menetapkan kecamatan, Korcam desa, Kordes RT/TPS.
     * Pertahankan rincian wilayah saat atasan mengedit tanpa memindahkan wilayah induk.
     *
     * @param  array<string, mixed>  $data
     * @return array{kecamatan_id: ?int, desa_id: ?int, rt_id: ?int}
     */
    public function resolveAnggota(User $actor, array $data, ?Anggota $existing = null): array
    {
        if ($actor->hasRoleEnum(Role::Korkab)) {
            $kecamatanId = (int) $data['kecamatan_id'];
            if ($existing && $existing->kecamatan_id === $kecamatanId) {
                return $existing->only(['kecamatan_id', 'desa_id', 'rt_id']);
            }

            return $this->resolve($kecamatanId, null, null);
        }

        if ($actor->hasRoleEnum(Role::Korcam)) {
            $desaId = (int) $data['desa_id'];
            if ($existing && $existing->desa_id === $desaId) {
                return $existing->only(['kecamatan_id', 'desa_id', 'rt_id']);
            }

            return $this->resolve(null, $desaId, null);
        }

        $rtId = $actor->hasRoleEnum(Role::Korte)
            ? ($existing?->rt_id ?? $actor->rt_id)
            : (int) $data['rt_id'];

        return $this->resolve(null, null, $rtId);
    }
}
