<x-app-layout title="Detail Anggota">
    <x-page-header :title="$anggota->nama" subtitle="Detail anggota" :back="route('anggota.index')" />

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Data Diri" class="lg:col-span-2">
            @if ($anggota->foto_path)
                <img src="{{ route('anggota.foto', $anggota) }}" alt="Foto {{ $anggota->nama }}" class="mb-5 h-40 w-40 rounded-2xl object-cover ring-1 ring-gray-200">
            @else
                <p class="mb-4 text-sm text-gray-500">Foto belum ditambahkan.</p>
            @endif
            <div class="mb-5">
                <p class="mb-2 text-xs font-semibold uppercase text-gray-500">Foto KTP</p>
                @if ($anggota->foto_ktp_path)
                    <a href="{{ route('anggota.foto-ktp', $anggota) }}" target="_blank" rel="noopener" class="inline-block" aria-label="Lihat foto KTP {{ $anggota->nama }} ukuran penuh">
                        <img src="{{ route('anggota.foto-ktp', $anggota) }}" alt="Foto KTP {{ $anggota->nama }}" class="h-40 w-64 rounded-2xl bg-gray-50 object-contain ring-1 ring-gray-200">
                    </a>
                @else
                    <p class="text-sm text-gray-500">Foto KTP belum ditambahkan.</p>
                @endif
            </div>
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">Tanggal Lahir</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->tanggal_lahir?->format('d-m-Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">NIK</dt>
                    <dd class="mt-1 font-mono text-lg text-gray-900">{{ $anggota->nik }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">Nomor HP</dt>
                    <dd class="mt-1 text-gray-900">
                        @if ($anggota->no_hp)
                            <a href="tel:{{ $anggota->no_hp }}" class="text-red-700 underline-offset-2 hover:underline">{{ $anggota->no_hp }}</a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">Bank / E-Wallet</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->bank_ewallet ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">Nomor Rekening</dt>
                    <dd class="mt-1 break-all font-mono text-gray-900">{{ $anggota->no_rekening ?? '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">Alamat</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->alamat }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">RT</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->no_rt ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">RW</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->no_rw ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">TPS</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->tps ?? '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase text-gray-500">Wilayah</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->wilayahLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">Diinput oleh</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->inputBy?->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase text-gray-500">Tanggal input</dt>
                    <dd class="mt-1 text-gray-900">{{ $anggota->created_at->translatedFormat('d F Y, H:i') }}</dd>
                </div>
            </dl>

            @canany(['update', 'delete'], $anggota)
                <div class="mt-6 flex flex-col gap-2 border-t border-gray-100 pt-4 sm:flex-row">
                    @can('update', $anggota)
                        <a href="{{ route('anggota.edit', $anggota) }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-gray-900 px-5 font-semibold text-white hover:bg-gray-800">
                            <x-icon name="pencil" class="h-5 w-5" /> Ubah Data
                        </a>
                    @endcan
                    @can('delete', $anggota)
                        <x-confirm-delete :action="route('anggota.destroy', $anggota)" title="Hapus anggota?" :message="'Data '.$anggota->nama.' akan dihapus dan akun loginnya dinonaktifkan.'">
                            <button type="button" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-5 font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50 sm:w-auto">
                                <x-icon name="trash" class="h-5 w-5" /> Hapus
                            </button>
                        </x-confirm-delete>
                    @endcan
                </div>
            @endcanany
        </x-card>

        <x-card title="Akun Login">
            @if ($anggota->user)
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-2"><dt class="text-gray-500">Username</dt><dd class="font-mono">{{ $anggota->user->username }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-gray-500">Status</dt>
                        <dd>
                            <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-green-100 text-green-700' => $anggota->user->is_active, 'bg-gray-200 text-gray-600' => ! $anggota->user->is_active])>
                                {{ $anggota->user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2"><dt class="text-gray-500">Login terakhir</dt><dd>{{ $anggota->user->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</dd></div>
                    @if ($anggota->user->must_change_password)
                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">Masih memakai password sementara.</p>
                    @endif
                </dl>
                @can('resetPassword', $anggota->user)
                    <div class="mt-4 border-t border-gray-100 pt-4">
                        <x-confirm-delete :action="route('akun.reset-password', $anggota->user)" method="POST" tone="amber"
                            title="Reset password?" message="Password lama tidak bisa dipakai lagi. Password baru akan ditampilkan satu kali." confirm="Ya, Reset">
                            <button type="button" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-amber-700 ring-1 ring-amber-200 hover:bg-amber-50">
                                <x-icon name="refresh" class="h-5 w-5" /> Reset Password
                            </button>
                        </x-confirm-delete>
                    </div>
                @endcan
            @else
                <p class="text-sm text-gray-500">Akun login tidak ditemukan.</p>
            @endif
        </x-card>
    </div>
</x-app-layout>
