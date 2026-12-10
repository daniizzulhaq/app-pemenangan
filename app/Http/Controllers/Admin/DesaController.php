<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wilayah\DesaRequest;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DesaController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'kecamatan_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:50'],
        ]);

        $desas = Desa::query()
            ->with('kecamatan:id,nama')
            ->withCount(['rts', 'anggotas'])
            ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->where('kecamatan_id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('nama', 'like', "%{$term}%"))
            ->orderBy('kecamatan_id')
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('wilayah.desa', [
            'desas' => $desas,
            'filters' => $filters,
            'kecamatans' => Kecamatan::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(DesaRequest $request): RedirectResponse
    {
        $desa = Desa::create($request->validated());
        $this->logger->log(ActivityLogger::CREATE, "Menambah desa {$desa->nama}", $desa);

        return back()->with('success', "Desa {$desa->nama} ditambahkan.");
    }

    public function update(DesaRequest $request, Desa $desa): RedirectResponse
    {
        $desa->update($request->validated());
        $this->logger->log(ActivityLogger::UPDATE, "Mengubah desa {$desa->nama}", $desa);

        return back()->with('success', 'Desa diperbarui.');
    }

    public function destroy(Desa $desa): RedirectResponse
    {
        if ($desa->rts()->exists() || $desa->users()->withTrashed()->exists() || $desa->anggotas()->withTrashed()->exists()) {
            return back()->with('error', "Desa {$desa->nama} masih memiliki RT/akun/anggota sehingga tidak bisa dihapus.");
        }

        $desa->delete();
        $this->logger->log(ActivityLogger::DELETE, "Menghapus desa {$desa->nama}");

        return back()->with('success', 'Desa dihapus.');
    }
}
