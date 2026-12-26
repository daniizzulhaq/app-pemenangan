<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Wilayah\ImportWilayahAction;
use App\Exports\WilayahTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wilayah\ImportWilayahRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WilayahImportController extends Controller
{
    public function create(): View
    {
        return view('wilayah.import');
    }

    public function store(ImportWilayahRequest $request, ImportWilayahAction $action): RedirectResponse
    {
        try {
            $hasil = $action->execute($request->file('file'));
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'File gagal dibaca. Pastikan format sesuai template (kolom: KECAMATAN, DESA, RT/RW, TPS).');
        }

        return redirect()->route('admin.wilayah.import')->with('success', sprintf(
            'Import selesai: %d kecamatan, %d desa, %d RT/TPS baru ditambahkan%s.',
            $hasil['kecamatan'], $hasil['desa'], $hasil['rt'],
            $hasil['dilewati'] ? ", {$hasil['dilewati']} baris dilewati (kecamatan kosong)" : '',
        ));
    }

    public function template(): BinaryFileResponse
    {
        return (new WilayahTemplateExport)->download('template-import-wilayah.xlsx');
    }
}
