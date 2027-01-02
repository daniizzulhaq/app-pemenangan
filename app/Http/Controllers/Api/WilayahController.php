<?php

namespace App\Http\Controllers\Api;

use App\Actions\Wilayah\ImportWilayahAction;
use App\Exports\WilayahTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Wilayah\DesaRequest;
use App\Http\Requests\Wilayah\ImportWilayahRequest;
use App\Http\Requests\Wilayah\KecamatanRequest;
use App\Http\Requests\Wilayah\RtRequest;
use App\Models\C1Upload;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Rt;
use App\Services\ActivityLogger;
use App\Support\MobileData;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function index(Request $request, string $level)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:50'], 'kecamatan_id' => ['nullable', 'integer'],
            'desa_id' => ['nullable', 'integer'], 'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/']]);
        $query = match ($level) {
            'kecamatan' => Kecamatan::withCount(['desas', 'anggotas']),
            'desa' => Desa::with('kecamatan')->withCount(['rts', 'anggotas'])
                ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->where('kecamatan_id', $id)),
            'rt' => Rt::with('desa.kecamatan')->withCount('anggotas')
                ->when($filters['desa_id'] ?? null, fn ($q, $id) => $q->where('desa_id', $id))
                ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->whereHas('desa', fn ($q) => $q->where('kecamatan_id', $id)))
                ->when($filters['no_tps'] ?? null, fn ($q, $tps) => $q->where('no_tps', $tps)),
            default => abort(404),
        };
        $rows = $query->when($filters['q'] ?? null, fn ($q, $s) => $q->where('nama', 'like', "%{$s}%"))->orderBy('nama')->paginate(25);

        return response()->json(MobileData::page($rows, fn ($row) => [
            ...$row->only(['id', 'nama', 'no_tps', 'desa_id', 'kecamatan_id', 'anggotas_count', 'desas_count', 'rts_count']),
            'kecamatan_id' => $level === 'rt' ? $row->desa->kecamatan_id : ($level === 'desa' ? $row->kecamatan_id : $row->id),
            'wilayah' => match ($level) {
                'desa' => $row->kecamatan->nama, 'rt' => $row->desa->nama.', '.$row->desa->kecamatan->nama, default => 'Kabupaten Pemalang'
            },
        ]));
    }

    public function kecamatan(KecamatanRequest $request, ?Kecamatan $kecamatan = null)
    {
        return $this->save($kecamatan ?? new Kecamatan, $request->validated());
    }

    public function desa(DesaRequest $request, ?Desa $desa = null)
    {
        return $this->save($desa ?? new Desa, $request->validated());
    }

    public function rt(RtRequest $request, ?Rt $rt = null)
    {
        return $this->save($rt ?? new Rt, $request->validated());
    }

    private function save($model, array $data)
    {
        $new = ! $model->exists;
        $model->fill($data)->save();
        app(ActivityLogger::class)->log($new ? ActivityLogger::CREATE : ActivityLogger::UPDATE, 'Memperbarui wilayah '.$model->nama, $model);

        return response()->json(['data' => $model->only(['id', 'nama', 'no_tps', 'desa_id', 'kecamatan_id'])], $new ? 201 : 200);
    }

    public function destroy(string $level, int $id)
    {
        $model = match ($level) {
            'kecamatan' => Kecamatan::findOrFail($id), 'desa' => Desa::findOrFail($id), 'rt' => Rt::findOrFail($id), default => abort(404)
        };
        $hasChildren = match ($level) {
            'kecamatan' => $model->desas()->exists(), 'desa' => $model->rts()->exists(), default => C1Upload::where('rt_id', $id)->exists()
        };
        abort_if($hasChildren || $model->users()->withTrashed()->exists() || $model->anggotas()->withTrashed()->exists(), 422, 'Wilayah masih memiliki data terkait dan tidak dapat dihapus.');
        $nama = $model->nama;
        $model->delete();
        app(ActivityLogger::class)->log(ActivityLogger::DELETE, 'Menghapus wilayah '.$nama);

        return response()->json(['message' => 'Wilayah berhasil dihapus.']);
    }

    public function import(ImportWilayahRequest $request, ImportWilayahAction $action)
    {
        return response()->json(['data' => $action->execute($request->file('file'))]);
    }

    public function template()
    {
        return (new WilayahTemplateExport)->download('template-import-wilayah.xlsx');
    }
}
