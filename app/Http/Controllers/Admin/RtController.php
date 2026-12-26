<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wilayah\RtRequest;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RtController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'kecamatan_id' => ['nullable', 'integer'],
            'desa_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:50'],
            'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
        ]);

        $rts = Rt::query()
            ->with('desa:id,kecamatan_id,nama', 'desa.kecamatan:id,nama')
            ->withCount('anggotas')
            ->when($filters['desa_id'] ?? null, fn ($q, $id) => $q->where('desa_id', $id))
            ->when(! ($filters['desa_id'] ?? null) && ($filters['kecamatan_id'] ?? null),
                fn ($q) => $q->whereHas('desa', fn ($q) => $q->where('kecamatan_id', $filters['kecamatan_id'])))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('nama', 'like', "%{$term}%"))
            ->when(isset($filters['no_tps']) && $filters['no_tps'] !== '', fn ($q) => $q->where('no_tps', $filters['no_tps']))
            ->orderBy('desa_id')
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('wilayah.rt', [
            'rts' => $rts,
            'filters' => $filters,
            'kecamatans' => Kecamatan::orderBy('nama')->get(['id', 'nama']),
            'desas' => Desa::query()
                ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->where('kecamatan_id', $id))
                ->with('kecamatan:id,nama')
                ->orderBy('nama')
                ->get(['id', 'kecamatan_id', 'nama']),
        ]);
    }

    public function store(RtRequest $request): RedirectResponse
    {
        $rt = Rt::create($request->validated());
        $this->logger->log(ActivityLogger::CREATE, "Menambah RT/TPS {$rt->nama}", $rt);

        return back()->with('success', "{$rt->nama} ditambahkan.");
    }

    public function update(RtRequest $request, Rt $rt): RedirectResponse
    {
        $rt->update($request->validated());
        $this->logger->log(ActivityLogger::UPDATE, "Mengubah RT/TPS {$rt->nama}", $rt);

        return back()->with('success', 'RT/TPS diperbarui.');
    }

    public function destroy(Rt $rt): RedirectResponse
    {
        if ($rt->users()->withTrashed()->exists() || $rt->anggotas()->withTrashed()->exists()) {
            return back()->with('error', "{$rt->nama} masih memiliki akun/anggota sehingga tidak bisa dihapus.");
        }

        $rt->delete();
        $this->logger->log(ActivityLogger::DELETE, "Menghapus RT/TPS {$rt->nama}");

        return back()->with('success', 'RT/TPS dihapus.');
    }
}
