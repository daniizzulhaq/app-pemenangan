<?php

namespace App\Http\Controllers;

use App\Actions\Akun\CreateKoordinatorAction;
use App\Actions\Akun\DeleteAkunAction;
use App\Actions\Akun\UpdateKoordinatorAction;
use App\Enums\Role;
use App\Http\Requests\Akun\StoreKoordinatorRequest;
use App\Http\Requests\Akun\UpdateKoordinatorRequest;
use App\Models\User;
use App\Services\WilayahScope;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola akun koordinator berjenjang (admin: semua akun).
 */
class AkunController extends Controller
{
    public function __construct(private readonly WilayahScope $wilayah) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $actor = $request->user();
        $roleOptions = $this->roleOptions($actor);
        $kecamatans = $this->wilayah->kecamatans($actor);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'kecamatan_id' => ['nullable', 'integer', Rule::in($kecamatans->pluck('id')->all())],
            'role' => ['nullable', Rule::in(array_map(fn (Role $r) => $r->value, $roleOptions))],
            'status' => ['nullable', Rule::in(['aktif', 'nonaktif'])],
        ]);

        $roles = isset($filters['role']) ? [Role::from($filters['role'])] : $this->defaultRoles($actor);

        $users = User::query()
            ->visibleTo($actor)
            ->whereKeyNot($actor->id)
            ->withRole($roles)
            ->search($filters['q'] ?? null)
            ->when(isset($filters['kecamatan_id']), fn ($q) => $q->where('users.kecamatan_id', $filters['kecamatan_id']))
            ->when(isset($filters['status']), fn ($q) => $q->where('is_active', $filters['status'] === 'aktif'))
            ->with(['roles', 'kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama', 'parent:id,name'])
            ->withCount('inputAnggotas')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('akun.index', compact('users', 'filters', 'roleOptions', 'kecamatans'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', User::class);

        $actor = $request->user();

        return view('akun.create', [
            'roles' => $actor->roleEnum()->creatableRoles(),
            'kecamatans' => $this->wilayah->kecamatans($actor),
        ]);
    }

    public function store(StoreKoordinatorRequest $request, CreateKoordinatorAction $action): RedirectResponse
    {
        ['user' => $user, 'password' => $password] = $action->execute($request->user(), $request->validated());

        return redirect()->route('kredensial')->with('credentials', [
            'judul' => 'Akun '.Role::from($request->validated('role'))->label().' berhasil dibuat',
            'nama' => $user->name,
            'username' => $user->username,
            'password' => $password,
            'no_hp' => $user->no_hp,
            'wa_link' => WhatsApp::link($user->no_hp, WhatsApp::credentialMessage($user->name, $user->username, $password)),
            'lanjut_url' => route('akun.create'),
            'lanjut_label' => 'Buat Akun Lagi',
            'kembali_url' => route('akun.index'),
            'kembali_label' => 'Ke Daftar Akun',
        ]);
    }

    public function show(User $akun): View
    {
        $this->authorize('view', $akun);

        $akun->load(['roles', 'kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama', 'parent:id,name', 'anggota:id,user_id'])
            ->loadCount(['inputAnggotas', 'children']);

        return view('akun.show', ['akun' => $akun]);
    }

    public function edit(User $akun): View
    {
        $this->authorize('update', $akun);

        $akun->load(['roles', 'kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama']);

        return view('akun.edit', ['akun' => $akun]);
    }

    public function update(UpdateKoordinatorRequest $request, User $akun, UpdateKoordinatorAction $action): RedirectResponse
    {
        if ($akun->hasRoleEnum(Role::Anggota)) {
            return back()->with('error', 'Data akun anggota diubah melalui menu Data Anggota.');
        }

        $action->execute($akun, $request->validated());

        return redirect()->route('akun.show', $akun)->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(User $akun, DeleteAkunAction $action): RedirectResponse
    {
        $this->authorize('delete', $akun);

        $action->execute($akun);

        return redirect()->route('akun.index')->with('success', 'Akun berhasil dihapus.');
    }

    /** @return list<Role> */
    private function roleOptions(User $actor): array
    {
        $level = $actor->roleEnum()->level();
        $roles = array_values(array_filter(Role::koordinator(), fn (Role $r) => $r->level() > $level));

        if ($actor->isAdmin()) {
            $roles[] = Role::Anggota;
        }

        return $roles;
    }

    /** @return list<Role> */
    private function defaultRoles(User $actor): array
    {
        return array_values(array_filter($this->roleOptions($actor), fn (Role $r) => $r !== Role::Anggota));
    }
}
