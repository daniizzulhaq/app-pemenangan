<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\C1\StoreC1Request;
use App\Models\ActivityLog;
use App\Models\C1Upload;
use App\Services\AccountPhotoService;
use App\Services\ActivityLogger;
use App\Services\DashboardService;
use App\Services\WilayahScope;
use App\Support\BankEwallet;
use App\Support\MobileData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class WorkspaceController extends Controller
{
    public function dashboard(Request $request, DashboardService $dashboard)
    {
        abort_if($request->user()->hasRoleEnum(Role::Anggota), 403);
        $filters = $request->validate([
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'desa_id' => ['nullable', 'integer', 'exists:desas,id'],
            'rt_id' => ['nullable', 'integer', 'exists:rts,id'],
        ]);
        $data = $dashboard->build($request->user(), $filters);
        $data['ranking'] = $data['ranking']->map(fn ($row) => [
            'id' => $row->id,
            'name' => $row->name,
            'role_label' => $row->roleEnum()?->label(),
            'wilayah' => $row->wilayahLabel(),
            'total_input' => (int) $row->total_input,
        ]);
        $data['terbaru'] = $data['terbaru']->map(MobileData::anggota(...));

        return response()->json($data);
    }

    public function profile(Request $request)
    {
        return response()->json(['user' => MobileData::user($request->user()),
            'anggota' => $request->user()->anggota ? MobileData::anggota($request->user()->anggota) : null]);
    }

    public function photo(Request $request, AccountPhotoService $photos, ActivityLogger $logger)
    {
        $user = $request->user();
        abort_unless($user->roleEnum()?->canInputAnggota(), 403);
        $data = $request->validate(['foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $photos->persist($data['foto'], $user->foto_path, function ($path) use ($user, $logger) {
            $user->update(['foto_path' => $path]);
            $logger->log(ActivityLogger::UPDATE, 'Memperbarui foto profil '.$user->name, $user);

            return $user;
        });

        return response()->json(['user' => MobileData::user($user)]);
    }

    public function options(Request $request, WilayahScope $scope)
    {
        $filters = $request->validate(['kecamatan_id' => ['nullable', 'integer'], 'desa_id' => ['nullable', 'integer']]);
        $user = $request->user();

        return response()->json([
            'kecamatans' => $scope->kecamatans($user),
            'desas' => $scope->desas($user, ($filters['kecamatan_id'] ?? null) ?: $user->kecamatan_id),
            'rts' => $scope->rts($user, ($filters['desa_id'] ?? null) ?: $user->desa_id),
            'bank_ewallet' => BankEwallet::all(),
        ]);
    }

    public function c1(Request $request)
    {
        $this->authorize('viewAny', C1Upload::class);
        $filters = $request->validate(['kecamatan_id' => ['nullable', 'integer'], 'desa_id' => ['nullable', 'integer'], 'rt_id' => ['nullable', 'integer']]);
        $rows = C1Upload::visibleTo($request->user())
            ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->whereHas('desa', fn ($q) => $q->where('kecamatan_id', $id)))
            ->when($filters['desa_id'] ?? null, fn ($q, $id) => $q->where('desa_id', $id))
            ->when($filters['rt_id'] ?? null, fn ($q, $id) => $q->where('rt_id', $id))
            ->with(['desa.kecamatan', 'rt', 'uploader'])->latest('id')->paginate(12);

        return response()->json(MobileData::page($rows, fn ($c) => [
            'id' => $c->id, 'nama' => $c->desa->nama.' · '.$c->rt->nama,
            'wilayah' => $c->desa->kecamatan->nama, 'catatan' => $c->catatan,
            'uploader' => $c->uploader?->name, 'foto_url' => '/c1/'.$c->id.'/foto',
            'created_at' => $c->created_at->toIso8601String(),
        ]));
    }

    public function uploadC1(StoreC1Request $request, ActivityLogger $logger)
    {
        $data = $request->validated();
        $path = $request->file('foto')->store('c1/'.$data['desa_id'].'/'.$data['rt_id'], 'local');
        if ($path === false) {
            throw new RuntimeException('Foto C1 gagal disimpan.');
        }
        try {
            $upload = DB::transaction(function () use ($data, $path, $request, $logger) {
                $upload = C1Upload::create(['desa_id' => $data['desa_id'], 'rt_id' => $data['rt_id'],
                    'uploaded_by' => $request->user()->id, 'foto_path' => $path, 'catatan' => $data['catatan'] ?? null]);
                $logger->log(ActivityLogger::CREATE, 'Mengunggah foto C1', $upload, ['desa_id' => $upload->desa_id, 'rt_id' => $upload->rt_id]);

                return $upload;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['data' => ['id' => $upload->id], 'message' => 'Foto C1 berhasil diunggah.'], 201);
    }

    public function logs(Request $request)
    {
        abort_unless($request->user()->can('view activity log'), 403);
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:50'], 'action' => ['nullable', Rule::in(array_keys(ActivityLogger::LABELS))]]);
        $rows = ActivityLog::with('user:id,name')->when($filters['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->when($filters['q'] ?? null, fn ($q, $s) => $q->where(fn ($q) => $q->where('description', 'like', "%{$s}%")
                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$s}%"))))->latest('id')->paginate(30);

        return response()->json([...MobileData::page($rows, fn ($l) => [
            'id' => $l->id, 'nama' => $l->description, 'wilayah' => $l->user?->name,
            'action' => ActivityLogger::LABELS[$l->action] ?? $l->action, 'created_at' => $l->created_at->toIso8601String(),
        ]), 'actions' => ActivityLogger::LABELS]);
    }
}
