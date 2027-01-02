<?php

namespace App\Http\Controllers\Api;

use App\Actions\Akun\CreateKoordinatorAction;
use App\Actions\Akun\DeleteAkunAction;
use App\Actions\Akun\ResetPasswordAction;
use App\Actions\Akun\ToggleUserActiveAction;
use App\Actions\Akun\UpdateKoordinatorAction;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akun\StoreKoordinatorRequest;
use App\Http\Requests\Akun\UpdateKoordinatorRequest;
use App\Models\MobileToken;
use App\Models\User;
use App\Support\MobileData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AkunController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $actor = $request->user();
        $roles = array_values(array_filter(Role::cases(), fn ($r) => $actor->roleEnum()->isAbove($r)
            && ($actor->isAdmin() || $r !== Role::Anggota)));
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'role' => ['nullable', Rule::in(array_column($roles, 'value'))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
            'kecamatan_id' => ['nullable', 'integer'],
            'desa_id' => ['nullable', 'integer'],
            'rt_id' => ['nullable', 'integer'],
        ]);
        $selected = ! empty($filters['role']) ? [Role::from($filters['role'])] : array_values(array_filter($roles, fn ($r) => $r !== Role::Anggota));
        $rows = User::visibleTo($actor)->whereKeyNot($actor->id)->withRole($selected)->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('is_active', $s === 'aktif'))
            ->when($filters['kecamatan_id'] ?? null, fn ($q, $id) => $q->where('kecamatan_id', $id))
            ->when($filters['desa_id'] ?? null, fn ($q, $id) => $q->where('desa_id', $id))
            ->when($filters['rt_id'] ?? null, fn ($q, $id) => $q->where('rt_id', $id))
            ->with(['roles', 'kecamatan', 'desa', 'rt'])->withCount('inputAnggotas')->orderBy('name')->paginate(20);

        return response()->json([...MobileData::page($rows, MobileData::user(...)),
            'roles' => array_map(fn ($r) => ['value' => $r->value, 'label' => $r->label()], $roles)]);
    }

    public function show(User $akun)
    {
        $this->authorize('view', $akun);

        return response()->json(['data' => MobileData::user($akun)]);
    }

    public function store(StoreKoordinatorRequest $request, CreateKoordinatorAction $action)
    {
        $result = $action->execute($request->user(), $request->validated());

        return response()->json(['data' => MobileData::user($result['user']),
            'credentials' => ['username' => $result['user']->username, 'password' => $result['password']]], 201);
    }

    public function update(UpdateKoordinatorRequest $request, User $akun, UpdateKoordinatorAction $action)
    {
        abort_if($akun->hasRoleEnum(Role::Anggota), 422, 'Ubah data anggota melalui menu Data Anggota.');
        $action->execute($akun, $request->validated());

        return response()->json(['data' => MobileData::user($akun->fresh())]);
    }

    public function status(Request $request, User $akun, ToggleUserActiveAction $action)
    {
        $this->authorize('toggleActive', $akun);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $action->execute($akun, $data['is_active']);
        if (! $data['is_active']) {
            MobileToken::where('user_id', $akun->id)->delete();
        }

        return response()->json(['data' => MobileData::user($akun->fresh())]);
    }

    public function reset(User $akun, ResetPasswordAction $action)
    {
        $this->authorize('resetPassword', $akun);
        $password = $action->execute($akun);
        MobileToken::where('user_id', $akun->id)->delete();

        return response()->json(['credentials' => ['username' => $akun->username, 'password' => $password]]);
    }

    public function destroy(User $akun, DeleteAkunAction $action)
    {
        $this->authorize('delete', $akun);
        $action->execute($akun);
        MobileToken::where('user_id', $akun->id)->delete();

        return response()->json(['message' => 'Akun berhasil dihapus.']);
    }
}
