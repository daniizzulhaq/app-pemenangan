<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wilayah\KecamatanRequest;
use App\Models\Kecamatan;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KecamatanController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $kecamatans = Kecamatan::query()
            ->when($q !== '', fn ($query) => $query->where('nama', 'like', "%{$q}%"))
            ->withCount(['desas', 'anggotas'])
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('wilayah.kecamatan', compact('kecamatans', 'q'));
    }

    public function store(KecamatanRequest $request): RedirectResponse
    {
        $kecamatan = Kecamatan::create($request->validated());
        $this->logger->log(ActivityLogger::CREATE, "Menambah kecamatan {$kecamatan->nama}", $kecamatan);

        return back()->with('success', "Kecamatan {$kecamatan->nama} ditambahkan.");
    }

    public function update(KecamatanRequest $request, Kecamatan $kecamatan): RedirectResponse
    {
        $kecamatan->update($request->validated());
        $this->logger->log(ActivityLogger::UPDATE, "Mengubah kecamatan {$kecamatan->nama}", $kecamatan);

        return back()->with('success', 'Kecamatan diperbarui.');
    }

    public function destroy(Kecamatan $kecamatan): RedirectResponse
    {
        if ($kecamatan->desas()->exists() || $kecamatan->users()->withTrashed()->exists() || $kecamatan->anggotas()->withTrashed()->exists()) {
            return back()->with('error', "Kecamatan {$kecamatan->nama} masih memiliki desa/akun/anggota sehingga tidak bisa dihapus.");
        }

        $kecamatan->delete();
        $this->logger->log(ActivityLogger::DELETE, "Menghapus kecamatan {$kecamatan->nama}");

        return back()->with('success', 'Kecamatan dihapus.');
    }
}
