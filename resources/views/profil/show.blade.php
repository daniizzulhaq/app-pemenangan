<x-app-layout title="Data Saya">
    <x-page-header title="Data Saya" subtitle="Data Anda yang terdaftar sebagai pendukung." />

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <div class="mb-4 flex items-center gap-3">
                @if ($anggota->foto_path)
                    <img src="{{ route('anggota.foto', $anggota) }}" alt="Foto {{ $anggota->nama }}" class="h-16 w-16 rounded-full object-cover">
                @else
                    <span class="grid h-12 w-12 place-items-center rounded-full bg-red-100 text-lg font-bold text-red-700">{{ mb_substr($anggota->nama, 0, 1) }}</span>
                @endif
                <div>
                    <p class="text-lg font-bold">{{ $anggota->nama }}</p>
                    <p class="text-sm text-gray-500">Anggota Tim Pemenangan</p>
                </div>
            </div>
            <dl class="grid gap-4 sm:grid-cols-2">
                <div><dt class="text-xs font-semibold uppercase text-gray-500">NIK</dt><dd class="mt-1 font-mono text-lg">{{ $anggota->nik }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Nomor HP</dt><dd class="mt-1">{{ $anggota->no_hp ?: '-' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Nomor Rekening</dt><dd class="mt-1 break-all font-mono">{{ $anggota->no_rekening ?? '-' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-gray-500">Alamat</dt><dd class="mt-1">{{ $anggota->alamat }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Kecamatan</dt><dd class="mt-1">{{ $anggota->kecamatan?->nama }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Desa</dt><dd class="mt-1">{{ $anggota->desa?->nama }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">RT / TPS</dt><dd class="mt-1">{{ $anggota->rt?->nama }}</dd></div>
            </dl>
            <p class="mt-5 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600">Ada data yang salah? Hubungi koordinator Anda untuk perbaikan.</p>
        </x-card>

        <x-card title="Koordinator Anda">
            @if ($korte)
                <p class="font-semibold">{{ $korte->name }}</p>
                <p class="text-sm text-gray-500">Koordinator RT/TPS</p>
                @if ($korte->no_hp)
                    <div class="mt-4 grid gap-2">
                        <a href="tel:{{ $korte->no_hp }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">
                            <x-icon name="phone" class="h-5 w-5" /> {{ $korte->no_hp }}
                        </a>
                        <a href="{{ $waKorte }}" target="_blank" rel="noopener"
                           class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-[#25D366] px-4 text-sm font-semibold text-white hover:brightness-95">
                            <x-icon name="whatsapp" class="h-5 w-5" /> Chat WhatsApp
                        </a>
                    </div>
                @endif
            @else
                <p class="text-sm text-gray-500">Belum ada koordinator untuk RT Anda.</p>
            @endif
        </x-card>
    </div>
</x-app-layout>
