<?php

namespace App\Http\Controllers;

use App\Services\WilayahScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sumber data dropdown berjenjang, dibatasi cakupan wilayah user.
 */
class WilayahOptionController extends Controller
{
    public function __construct(private readonly WilayahScope $wilayah) {}

    public function desa(Request $request): JsonResponse
    {
        $id = $request->integer('kecamatan_id') ?: null;

        return response()->json($this->wilayah->desas($request->user(), $id)->map->only(['id', 'nama'])->values());
    }

    public function rt(Request $request): JsonResponse
    {
        $id = $request->integer('desa_id') ?: null;

        return response()->json($this->wilayah->rts($request->user(), $id)->map->only(['id', 'nama'])->values());
    }
}
