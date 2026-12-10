<x-app-layout title="Detail Akun">
    <x-page-header :title="$akun->name" :subtitle="$akun->roleEnum()?->label()" :back="route('akun.index')" />

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Informasi Akun" class="lg:col-span-2">
            @if ($akun->foto_path)
                <a href="{{ route('akun.foto', $akun) }}" target="_blank" rel="noopener" class="mb-5 inline-block" aria-label="Lihat foto {{ $akun->name }} ukuran penuh">
                    <img src="{{ route('akun.foto', $akun) }}" alt="Foto {{ $akun->name }}" class="h-40 w-32 rounded-2xl bg-gray-50 object-contain ring-1 ring-gray-200">
                </a>
            @endif
            @unless ($akun->hasRole(App\Enums\Role::Anggota->value))
                <div class="mb-5">
                    <p class="mb-2 text-xs font-semibold uppercase text-gray-500">Foto KTP</p>
                    @if ($akun->foto_ktp_path)
                        <a href="{{ route('akun.foto-ktp', $akun) }}" target="_blank" rel="noopener" class="inline-block" aria-label="Lihat foto KTP {{ $akun->name }} ukuran penuh">
                            <img src="{{ route('akun.foto-ktp', $akun) }}" alt="Foto KTP {{ $akun->name }}" class="h-40 w-64 rounded-2xl bg-gray-50 object-contain ring-1 ring-gray-200">
                        </a>
                    @else
                        <p class="text-sm text-gray-500">Foto KTP belum ditambahkan.</p>
                    @endif
                </div>
            @endunless
            <dl class="grid gap-4 sm:grid-cols-2">
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Tanggal Lahir</dt><dd class="mt-1">{{ $akun->tanggal_lahir?->format('d-m-Y') ?? '-' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Username</dt><dd class="mt-1 font-mono text-lg">{{ $akun->username }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Nomor HP</dt><dd class="mt-1">{{ $akun->no_hp ?: '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-gray-500">Wilayah</dt><dd class="mt-1">{{ $akun->wilayahLabel() }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Dibuat oleh</dt><dd class="mt-1">{{ $akun->parent?->name ?? '-' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Login terakhir</dt><dd class="mt-1">{{ $akun->last_login_at?->translatedFormat('d M Y, H:i') ?? 'Belum pernah' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Anggota diinput</dt><dd class="mt-1 text-lg font-bold">{{ number_format($akun->input_anggotas_count, 0, ',', '.') }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Akun dibuat</dt><dd class="mt-1 text-lg font-bold">{{ number_format($akun->children_count, 0, ',', '.') }}</dd></div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">Status</dt>
                    <dd class="mt-1 flex flex-wrap gap-2">
                        <span @class(['rounded-full px-2.5 py-0.5 text-xs font-semibold', 'bg-green-100 text-green-700' => $akun->is_active, 'bg-gray-200 text-gray-600' => ! $akun->is_active])>
                            {{ $akun->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                        @if ($akun->must_change_password)
                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Password sementara</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-card>

        <x-card title="Tindakan">
            <div class="grid gap-2">
                @if ($akun->anggota)
                    <a href="{{ route('anggota.show', $akun->anggota) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">
                        <x-icon name="id" class="h-5 w-5" /> Lihat Data Anggota
                    </a>
                @else
                    @can('update', $akun)
                        <a href="{{ route('akun.edit', $akun) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white hover:bg-gray-800">
                            <x-icon name="pencil" class="h-5 w-5" /> Ubah Data
                        </a>
                    @endcan
                @endif

                @can('resetPassword', $akun)
                    <x-confirm-delete :action="route('akun.reset-password', $akun)" method="POST" tone="amber" confirm="Ya, Reset"
                        title="Reset password?" message="Password lama tidak bisa dipakai lagi. Password baru akan ditampilkan satu kali.">
                        <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-amber-700 ring-1 ring-amber-200 hover:bg-amber-50">
                            <x-icon name="refresh" class="h-5 w-5" /> Reset Password
                        </button>
                    </x-confirm-delete>
                @endcan

                @can('toggleActive', $akun)
                    <x-confirm-delete :action="route('akun.status', $akun)" method="PATCH" :tone="$akun->is_active ? 'red' : 'amber'"
                        :title="$akun->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?'"
                        :message="$akun->is_active ? $akun->name.' tidak akan bisa login sampai diaktifkan kembali.' : $akun->name.' akan bisa login kembali.'"
                        :confirm="$akun->is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'">
                        <button type="button" @class([
                            'inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold ring-1',
                            'text-red-700 ring-red-200 hover:bg-red-50' => $akun->is_active,
                            'text-green-700 ring-green-200 hover:bg-green-50' => ! $akun->is_active,
                        ])>
                            <x-icon name="power" class="h-5 w-5" /> {{ $akun->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                        </button>
                    </x-confirm-delete>
                @endcan
                @can('delete', $akun)
                    <x-confirm-delete :action="route('akun.destroy', $akun)" title="Hapus akun?"
                        :message="'Akun '.$akun->name.' akan dihapus dan tidak bisa login lagi. Data anggota serta akun bawahannya tetap tersimpan.'">
                        <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50">
                            <x-icon name="trash" class="h-5 w-5" /> Hapus Akun
                        </button>
                    </x-confirm-delete>
                @endcan
            </div>
        </x-card>
    </div>
</x-app-layout>
