<?php

namespace App\Http\Controllers;

use App\Exports\AnggotaExport;
use App\Models\Anggota;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AnggotaExportController extends Controller
{
    public function __invoke(Request $request, ActivityLogger $logger): BinaryFileResponse
    {
        $this->authorize('export', Anggota::class);

        $filters = array_filter($request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'kecamatan_id' => ['nullable', 'integer'],
            'desa_id' => ['nullable', 'integer'],
            'rt_id' => ['nullable', 'integer'],
            'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
        ]), fn ($value) => $value !== null && $value !== '');

        $logger->log(ActivityLogger::EXPORT, 'Export data anggota ke Excel', properties: ['filter' => $filters]);

        return (new AnggotaExport($request->user(), $filters))
            ->download('anggota-'.now()->format('Ymd-His').'.xlsx');
    }
}
