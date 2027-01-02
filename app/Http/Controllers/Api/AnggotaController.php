<?php

namespace App\Http\Controllers\Api;

use App\Actions\Anggota\CreateAnggotaAction;
use App\Actions\Anggota\DeleteAnggotaAction;
use App\Actions\Anggota\UpdateAnggotaAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Anggota\StoreAnggotaRequest;
use App\Http\Requests\Anggota\UpdateAnggotaRequest;
use App\Models\Anggota;
use App\Support\MobileData;
use Illuminate\Http\Request;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Anggota::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'kecamatan_id' => ['nullable', 'integer'], 'desa_id' => ['nullable', 'integer'],
            'rt_id' => ['nullable', 'integer'], 'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
        ]);
        $rows = Anggota::visibleTo($request->user())->search($filters['q'] ?? null)->filterWilayah($filters)
            ->with(['kecamatan', 'desa', 'rt', 'inputBy', 'user'])->latest('id')->paginate(20);

        return response()->json(MobileData::page($rows, MobileData::anggota(...)));
    }

    public function show(Anggota $anggota)
    {
        $this->authorize('view', $anggota);

        return response()->json(['data' => MobileData::anggota($anggota)]);
    }

    public function store(StoreAnggotaRequest $request, CreateAnggotaAction $action)
    {
        $result = $action->execute($request->user(), $request->validated());

        return response()->json([
            'data' => MobileData::anggota($result['anggota']),
            'credentials' => ['username' => $result['user']->username, 'password' => $result['password']],
        ], 201);
    }

    public function update(UpdateAnggotaRequest $request, Anggota $anggota, UpdateAnggotaAction $action)
    {
        $result = $action->execute($request->user(), $anggota, $request->validated());

        return response()->json(['data' => MobileData::anggota($result->fresh())]);
    }

    public function destroy(Anggota $anggota, DeleteAnggotaAction $action)
    {
        $this->authorize('delete', $anggota);
        $action->execute($anggota);

        return response()->json(['message' => 'Anggota berhasil dihapus.']);
    }
}
