<?php

namespace App\Http\Controllers;

use App\Http\Requests\C1\StoreC1Request;
use App\Models\C1Upload;
use App\Services\ActivityLogger;
use App\Services\WilayahScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class C1UploadController extends Controller
{
    public function __construct(private readonly WilayahScope $wilayah) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', C1Upload::class);
        $filters = $request->validate([
            'kecamatan_id' => ['nullable', 'integer'],
            'desa_id' => ['nullable', 'integer'],
            'rt_id' => ['nullable', 'integer'],
        ]);

        $uploads = C1Upload::query()->visibleTo($request->user())
            ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->whereHas('desa', fn ($q) => $q->where('kecamatan_id', $id)))
            ->when($filters['desa_id'] ?? null, fn ($q, $id) => $q->where('desa_id', $id))
            ->when($filters['rt_id'] ?? null, fn ($q, $id) => $q->where('rt_id', $id))
            ->with(['desa.kecamatan', 'rt:id,nama', 'uploader:id,name'])
            ->latest('id')->paginate(12)->withQueryString();

        return view('c1.index', [
            'uploads' => $uploads,
            'filters' => $filters,
            'kecamatans' => $this->wilayah->kecamatans($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', C1Upload::class);

        return view('c1.create', [
            'kecamatans' => $this->wilayah->kecamatans($request->user()),
            'selected' => $request->user()->only(['kecamatan_id', 'desa_id']),
        ]);
    }

    public function store(StoreC1Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $path = $request->file('foto')->store('c1/'.$data['desa_id'].'/'.$data['rt_id'], 'local');
        if ($path === false) {
            throw new RuntimeException('Foto C1 gagal disimpan.');
        }

        try {
            DB::transaction(function () use ($data, $path, $request, $logger) {
                $upload = C1Upload::create([
                    'desa_id' => $data['desa_id'],
                    'rt_id' => $data['rt_id'],
                    'uploaded_by' => $request->user()->id,
                    'foto_path' => $path,
                    'catatan' => $data['catatan'] ?? null,
                ]);
                $logger->log(ActivityLogger::CREATE, 'Mengunggah foto C1', $upload, [
                    'desa_id' => $upload->desa_id, 'rt_id' => $upload->rt_id,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('c1.index', ['kecamatan_id' => $data['kecamatan_id'], 'desa_id' => $data['desa_id'], 'rt_id' => $data['rt_id']])
            ->with('success', 'Foto C1 berhasil diunggah.');
    }

    public function foto(Request $request, C1Upload $c1): StreamedResponse
    {
        $this->authorize('view', $c1);
        abort_unless(Storage::disk('local')->exists($c1->foto_path), 404);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

        if ($request->boolean('download')) {
            return Storage::disk('local')->download($c1->foto_path, 'c1-desa-'.$c1->desa_id.'-rt-tps-'.$c1->rt_id.'-'.$c1->id.'.'.pathinfo($c1->foto_path, PATHINFO_EXTENSION), $headers);
        }

        return Storage::disk('local')->response($c1->foto_path, null, $headers);
    }
}
