<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Anggota;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Menyusun data dashboard koordinator: kartu statistik, rekap per wilayah
 * di bawahnya (dengan drill-down), dan ranking koordinator paling aktif.
 */
class DashboardService
{
    public function __construct(private readonly WilayahScope $scope) {}

    /**
     * @param  array{kecamatan_id?: ?int, desa_id?: ?int, rt_id?: ?int}  $requested
     * @return array<string, mixed>
     */
    public function build(User $user, array $requested): array
    {
        $focus = $this->resolveFocus($user, $requested);

        return [
            'focus' => $focus,
            'breadcrumbs' => $this->breadcrumbs($user, $focus),
            'stats' => $this->stats($user, $focus),
            'rekap' => $this->rekap($user, $focus),
            'ranking' => $this->ranking($user, $focus),
            'terbaru' => $this->anggotaQuery($user, $focus)
                ->with(['kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama'])
                ->latest('anggotas.created_at')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * Fokus wilayah = wilayah milik user + drill-down yang diminta (bila masih dalam cakupan).
     *
     * @return array{kecamatan_id: ?int, desa_id: ?int, rt_id: ?int, level: string}
     */
    private function resolveFocus(User $user, array $requested): array
    {
        $focus = [
            'kecamatan_id' => $user->kecamatan_id,
            'desa_id' => $user->desa_id,
            'rt_id' => $user->rt_id,
        ];

        if ($this->scope->isGlobal($user)) {
            $focus = ['kecamatan_id' => null, 'desa_id' => null, 'rt_id' => null];
        }

        // Ambil drill-down terdalam yang diminta, lengkapi induknya, lalu cek cakupan.
        $drill = $this->scope->resolve(
            $requested['kecamatan_id'] ?? null,
            $requested['desa_id'] ?? null,
            $requested['rt_id'] ?? null,
        );

        if ($drill['kecamatan_id'] && $this->scope->coversLocation($user, $drill['kecamatan_id'], $drill['desa_id'], $drill['rt_id'])) {
            $focus = $drill;
        }

        $focus['level'] = match (true) {
            (bool) $focus['rt_id'] => 'rt',
            (bool) $focus['desa_id'] => 'desa',
            (bool) $focus['kecamatan_id'] => 'kecamatan',
            default => 'kabupaten',
        };

        return $focus;
    }

    private function anggotaQuery(User $user, array $focus): Builder
    {
        return Anggota::query()->visibleTo($user)->filterWilayah($focus);
    }

    /** @return array<string, int> */
    private function stats(User $user, array $focus): array
    {
        $row = $this->anggotaQuery($user, $focus)
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN anggotas.created_at >= ? THEN 1 ELSE 0 END) as hari_ini', [now()->startOfDay()])
            ->selectRaw('SUM(CASE WHEN anggotas.created_at >= ? THEN 1 ELSE 0 END) as minggu_ini', [now()->startOfWeek()])
            ->first();

        $level = $user->roleEnum()?->level() ?? 0;
        $rolesDibawah = array_values(array_filter(
            Role::koordinator(),
            fn (Role $r) => $r->level() > $level,
        ));

        $koordinator = $rolesDibawah
            ? User::query()
                ->visibleTo($user)
                ->withRole($rolesDibawah)
                ->whereKeyNot($user->id)
                ->when($focus['kecamatan_id'], fn ($q, $id) => $q->where('users.kecamatan_id', $id))
                ->when($focus['desa_id'], fn ($q, $id) => $q->where('users.desa_id', $id))
                ->when($focus['rt_id'], fn ($q, $id) => $q->where('users.rt_id', $id))
                ->count()
            : 0;

        return [
            'total' => (int) $row->total,
            'hari_ini' => (int) $row->hari_ini,
            'minggu_ini' => (int) $row->minggu_ini,
            'koordinator' => $koordinator,
        ];
    }

    /**
     * Rekap per wilayah satu tingkat di bawah fokus.
     * Kabupaten -> per kecamatan, kecamatan -> per desa, desa -> per RT, RT -> per penginput.
     *
     * @return array{judul: string, kolom: string, rows: Collection<int, array<string, mixed>>}
     */
    private function rekap(User $user, array $focus): array
    {
        [$judul, $kolom, $column, $children] = match ($focus['level']) {
            'kabupaten' => ['Rekap per Kecamatan', 'Kecamatan', 'kecamatan_id', Kecamatan::orderBy('nama')->get(['id', 'nama'])],
            'kecamatan' => ['Rekap per Desa', 'Desa', 'desa_id', Desa::where('kecamatan_id', $focus['kecamatan_id'])->orderBy('nama')->get(['id', 'nama'])],
            'desa' => ['Rekap per RT/TPS', 'RT/TPS', 'rt_id', Rt::where('desa_id', $focus['desa_id'])->orderBy('nama')->get(['id', 'nama'])],
            default => ['Rekap per Penginput', 'Penginput', 'input_by', null],
        };

        $counts = $this->anggotaQuery($user, $focus)
            ->toBase()
            ->select("anggotas.{$column} as gid")
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN anggotas.created_at >= ? THEN 1 ELSE 0 END) as hari_ini', [now()->startOfDay()])
            ->groupBy("anggotas.{$column}")
            ->get()
            ->keyBy('gid');

        // Level RT: daftar penginput diambil dari hasil hitungan.
        $children ??= User::withTrashed()->whereIn('id', $counts->keys())->orderBy('name')->get(['id', 'name as nama']);

        // Korcam/Kordes/Korte hanya melihat anak wilayah yang masuk cakupannya.
        $rows = $children
            ->filter(fn ($child) => $this->childVisible($user, $column, $child->id))
            ->map(fn ($child) => [
                'id' => $child->id,
                'nama' => $child->nama,
                'total' => (int) ($counts[$child->id]->total ?? 0),
                'hari_ini' => (int) ($counts[$child->id]->hari_ini ?? 0),
                'drill' => $column === 'input_by' ? null : [str_replace('_id', '', $column).'_id' => $child->id],
            ])
            ->sortByDesc('total')
            ->values();

        $pending = $counts->get('');
        if ($pending && in_array($column, ['desa_id', 'rt_id'], true)) {
            $rows->push([
                'id' => null,
                'nama' => $column === 'desa_id' ? 'Desa belum ditentukan' : 'RT/TPS belum ditentukan',
                'total' => (int) $pending->total,
                'hari_ini' => (int) $pending->hari_ini,
                'drill' => null,
            ]);
            $rows = $rows->sortByDesc('total')->values();
        }

        return ['judul' => $judul, 'kolom' => $kolom, 'rows' => $rows];
    }

    private function childVisible(User $user, string $column, int $id): bool
    {
        if ($this->scope->isGlobal($user)) {
            return true;
        }

        return match ($column) {
            'desa_id' => ! $user->desa_id || $user->desa_id === $id,
            'rt_id' => ! $user->rt_id || $user->rt_id === $id,
            default => true,
        };
    }

    /** @return Collection<int, User> */
    private function ranking(User $user, array $focus): Collection
    {
        return User::query()
            ->visibleTo($user)
            ->withRole(Role::koordinator())
            ->with(['roles', 'kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama'])
            ->withCount(['inputAnggotas as total_input' => fn (Builder $q) => $q->filterWilayah($focus)])
            ->withCount(['inputAnggotas as input_minggu_ini' => fn (Builder $q) => $q->filterWilayah($focus)->inputThisWeek()])
            ->orderByDesc('total_input')
            ->orderBy('name')
            ->limit(10)
            ->get()
            ->filter(fn (User $u) => $u->total_input > 0)
            ->values();
    }

    /** @return list<array{label: string, params: array<string, int>}> */
    private function breadcrumbs(User $user, array $focus): array
    {
        $crumbs = [];

        if ($this->scope->isGlobal($user)) {
            $crumbs[] = ['label' => 'Kabupaten Pemalang', 'params' => []];
        }

        if ($focus['kecamatan_id']) {
            $crumbs[] = ['label' => 'Kec. '.Kecamatan::whereKey($focus['kecamatan_id'])->value('nama'), 'params' => ['kecamatan_id' => $focus['kecamatan_id']]];
        }

        if ($focus['desa_id']) {
            $crumbs[] = ['label' => 'Desa '.Desa::whereKey($focus['desa_id'])->value('nama'), 'params' => ['desa_id' => $focus['desa_id']]];
        }

        if ($focus['rt_id']) {
            $crumbs[] = ['label' => Rt::whereKey($focus['rt_id'])->value('nama'), 'params' => ['rt_id' => $focus['rt_id']]];
        }

        // Koordinator tidak bisa naik di atas wilayahnya sendiri.
        $minLevel = match ($user->roleEnum()) {
            Role::Korcam => 1,
            Role::Kordes => 2,
            Role::Korte => 3,
            default => 0,
        };
        $offset = $this->scope->isGlobal($user) ? 0 : 1;

        return array_slice($crumbs, max(0, $minLevel - $offset));
    }
}
