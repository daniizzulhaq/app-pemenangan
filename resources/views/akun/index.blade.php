<x-app-layout title="Kelola Akun">
    <x-page-header title="Kelola Akun" :subtitle="number_format($users->total(), 0, ',', '.').' akun di wilayah Anda'">
        @can('create', App\Models\User::class)
        <x-slot:actions>
            <a href="{{ route('akun.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-red-700">
                <x-icon name="plus" class="h-5 w-5" /> Buat Akun
            </a>
        </x-slot:actions>
        @endcan
    </x-page-header>

    @php($showKecamatan = $kecamatans->count() > 1)
    <form method="GET" @class(['mb-4 grid gap-2', 'sm:grid-cols-[1fr_auto_auto_auto_auto]' => $showKecamatan, 'sm:grid-cols-[1fr_auto_auto_auto]' => ! $showKecamatan])>
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama / no HP"
                   class="block min-h-12 w-full rounded-xl border-gray-300 pl-10 text-base shadow-sm focus:border-red-500 focus:ring-red-500">
        </div>
        <div class="grid grid-cols-2 gap-2 sm:contents">
            @if ($showKecamatan)
                <div class="col-span-2 sm:col-span-1">
                <x-select name="kecamatan_id" aria-label="Kecamatan" onchange="this.form.submit()">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatans as $kec)
                        <option value="{{ $kec->id }}" @selected((string) ($filters['kecamatan_id'] ?? '') === (string) $kec->id)>{{ $kec->nama }}</option>
                    @endforeach
                </x-select>
                </div>
            @endif
            <x-select name="role" aria-label="Jabatan" onchange="this.form.submit()">
                <option value="">Semua koordinator</option>
                @foreach ($roleOptions as $role)
                    <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->shortLabel() }}</option>
                @endforeach
            </x-select>
            <x-select name="status" aria-label="Status" onchange="this.form.submit()">
                <option value="">Semua status</option>
                <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>Nonaktif</option>
            </x-select>
        </div>
        <button class="min-h-12 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Cari</button>
    </form>

    @if ($users->isEmpty())
        <x-card>
            <x-empty-state title="Belum ada akun" icon="user-group">
                Buat akun koordinator untuk wilayah di bawah Anda.
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-2 md:grid-cols-2">
            @foreach ($users as $u)
                <div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200/70">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('akun.show', $u) }}" class="min-w-0 hover:text-red-700">
                            <p class="truncate font-semibold">{{ $u->name }}</p>
                            <p class="font-mono text-sm text-gray-500">{{ $u->username }}</p>
                        </a>
                        <div class="flex shrink-0 flex-col items-end gap-1">
                            <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">{{ $u->roleEnum()?->shortLabel() }}</span>
                            @unless ($u->is_active)
                                <span class="rounded-full bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-600">Nonaktif</span>
                            @endunless
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">{{ $u->wilayahLabel() }}</p>
                    <div class="mt-3 flex items-center justify-between border-t border-gray-100 pt-3 text-xs text-gray-500">
                        <span>{{ number_format($u->input_anggotas_count, 0, ',', '.') }} anggota diinput</span>
                        <span>{{ $u->last_login_at ? 'Login '.$u->last_login_at->diffForHumans() : 'Belum pernah login' }}</span>
                    </div>
                    @can('delete', $u)
                        <div class="mt-3 border-t border-gray-100 pt-3">
                            <x-confirm-delete :action="route('akun.destroy', $u)" title="Hapus akun?"
                                :message="'Akun '.$u->name.' akan dihapus dan tidak bisa login lagi. Data anggota serta akun bawahannya tetap tersimpan.'">
                                <button type="button" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
                                    <x-icon name="trash" class="h-5 w-5" /> Hapus Akun
                                </button>
                            </x-confirm-delete>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $users->onEachSide(1)->links() }}</div>
    @endif
</x-app-layout>
