<?php

namespace App\Http\Controllers;

use App\Actions\Anggota\CreateAnggotaAction;
use App\Actions\Anggota\DeleteAnggotaAction;
use App\Actions\Anggota\UpdateAnggotaAction;
use App\Enums\Role;
use App\Http\Requests\Anggota\StoreAnggotaRequest;
use App\Http\Requests\Anggota\UpdateAnggotaRequest;
use App\Models\Anggota;
use App\Models\User;
use App\Services\WilayahScope;
use App\Support\WhatsApp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnggotaController extends Controller
{
    public function __construct(private readonly WilayahScope $wilayah) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Anggota::class);

        $user = $request->user();
        $filters = $this->filters($request);

        $anggotas = Anggota::query()
            ->visibleTo($user)
            ->filterWilayah($filters)
            ->search($filters['q'] ?? null)
            ->with(['kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama,no_tps', 'inputBy:id,name'])
            ->latest('anggotas.id')
            ->paginate(20)
            ->withQueryString();

        return view('anggota.index', [
            'anggotas' => $anggotas,
            'filters' => $filters,
            'kecamatans' => $this->wilayah->kecamatans($user),
            'tpsOptions' => $this->wilayah->tpsNumbers($user, $filters),
            'canExport' => $user->can('export', Anggota::class),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Anggota::class);

        return view('anggota.create', $this->formData($request->user(), new Anggota));
    }

    public function store(StoreAnggotaRequest $request, CreateAnggotaAction $action): RedirectResponse
    {
        ['anggota' => $anggota, 'user' => $akun, 'password' => $password] =
            $action->execute($request->user(), $request->validated());

        return redirect()->route('kredensial')->with('credentials', [
            'judul' => 'Anggota berhasil disimpan',
            'nama' => $anggota->nama,
            'username' => $akun->username,
            'password' => $password,
            'no_hp' => $anggota->no_hp,
            'wa_link' => WhatsApp::link($anggota->no_hp, WhatsApp::credentialMessage($anggota->nama, $akun->username, $password)),
            'lanjut_url' => route('anggota.create'),
            'lanjut_label' => 'Registrasi Anggota Lagi',
            'kembali_url' => route('anggota.index'),
            'kembali_label' => 'Ke Daftar Anggota',
        ]);
    }

    public function show(Anggota $anggota): View
    {
        $this->authorize('view', $anggota);

        $anggota->load(['kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama,no_tps', 'inputBy:id,name,no_hp', 'user:id,username,is_active,last_login_at,must_change_password']);

        return view('anggota.show', ['anggota' => $anggota]);
    }

    public function foto(Anggota $anggota): StreamedResponse
    {
        $this->authorize('view', $anggota);
        abort_unless($anggota->foto_path && Storage::disk('local')->exists($anggota->foto_path), 404);

        return Storage::disk('local')->response($anggota->foto_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function fotoKtp(Anggota $anggota): StreamedResponse
    {
        $this->authorize('view', $anggota);
        abort_unless($anggota->foto_ktp_path && Storage::disk('local')->exists($anggota->foto_ktp_path), 404);

        return Storage::disk('local')->response($anggota->foto_ktp_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit(Request $request, Anggota $anggota): View
    {
        $this->authorize('update', $anggota);

        return view('anggota.edit', $this->formData($request->user(), $anggota));
    }

    public function update(UpdateAnggotaRequest $request, Anggota $anggota, UpdateAnggotaAction $action): RedirectResponse
    {
        $action->execute($request->user(), $anggota, $request->validated());

        return redirect()->route('anggota.show', $anggota)->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggota, DeleteAnggotaAction $action): RedirectResponse
    {
        $this->authorize('delete', $anggota);

        $action->execute($anggota);

        return redirect()->route('anggota.index')->with('success', "Anggota {$anggota->nama} berhasil dihapus.");
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'kecamatan_id' => ['nullable', 'integer'],
            'desa_id' => ['nullable', 'integer'],
            'rt_id' => ['nullable', 'integer'],
            'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
        ]);
    }

    /** @return array<string, mixed> */
    private function formData(User $user, Anggota $anggota): array
    {
        $isKorte = $user->hasRoleEnum(Role::Korte);

        if ($isKorte) {
            $user->loadMissing(['kecamatan:id,nama', 'desa:id,nama', 'rt:id,nama']);
        }

        return [
            'anggota' => $anggota,
            'isKorte' => $isKorte,
            'wilayahLevel' => $user->roleEnum()->anggotaInputLevel(),
            'wilayahKorte' => $isKorte ? $user->wilayahLabel() : null,
            'kecamatans' => $isKorte ? collect() : $this->wilayah->kecamatans($user),
        ];
    }
}
