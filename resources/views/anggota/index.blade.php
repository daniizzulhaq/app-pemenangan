<x-app-layout title="Data Anggota">
    <x-page-header title="Data Anggota" :subtitle="number_format($anggotas->total(), 0, ',', '.').' anggota'">
        <x-slot:actions>
            @if ($canExport)
                <a href="{{ route('anggota.export', request()->query()) }}"
                   class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 text-sm font-semibold text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50">
                    <x-icon name="download" class="h-5 w-5" /> Export Excel
                </a>
            @endif
            @can('create', App\Models\Anggota::class)
                <a href="{{ route('anggota.create') }}" class="hidden min-h-11 items-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-red-700 sm:inline-flex">
                    <x-icon name="plus" class="h-5 w-5" /> Registrasi Anggota
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('anggota.index') }}" class="mb-4 space-y-3">
        <div class="flex gap-2">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-gray-400" />
                <label for="pencarian-anggota" class="sr-only">Cari nama, NIK, no HP, desa, atau kecamatan</label>
                <input id="pencarian-anggota" type="search" name="q" maxlength="50" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama, NIK, HP, desa, kecamatan"
                       class="block min-h-12 w-full rounded-xl border-gray-300 pl-10 text-base shadow-sm focus:border-red-500 focus:ring-red-500">
            </div>
            <button type="submit" class="min-h-12 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Cari</button>
        </div>
        <div class="rounded-2xl bg-white p-3 ring-1 ring-gray-200">
            <p class="mb-3 text-sm font-semibold text-gray-900">Filter wilayah</p>
            <x-wilayah-select :kecamatans="$kecamatans" :selected="$filters" compact show-labels />
            <div class="mt-3 sm:max-w-xs">
                <x-select name="no_tps" label="TPS">
                    <option value="">Semua TPS</option>
                    @if (isset($filters['no_tps']) && $filters['no_tps'] !== '' && ! $tpsOptions->containsStrict($filters['no_tps']))
                        <option value="{{ $filters['no_tps'] }}" selected>TPS {{ $filters['no_tps'] }}</option>
                    @endif
                    @foreach ($tpsOptions as $tps)
                        <option value="{{ $tps }}" @selected(($filters['no_tps'] ?? '') === $tps)>TPS {{ $tps }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="mt-3 flex justify-end gap-2">
                <a href="{{ route('anggota.index') }}" class="min-h-11 rounded-xl px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-100">Reset</a>
                <button type="submit" class="min-h-11 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white">Terapkan Filter</button>
            </div>
        </div>
    </form>

    @if ($anggotas->isEmpty())
        <x-card>
            <x-empty-state :title="$filters ? 'Data tidak ditemukan' : 'Belum ada anggota'">
                {{ $filters ? 'Coba ubah kata kunci atau filter wilayah.' : 'Mulai input data pendukung di wilayah Anda.' }}
                @can('create', App\Models\Anggota::class)
                    <x-slot:action>
                        <a href="{{ route('anggota.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white">
                            <x-icon name="plus" class="h-5 w-5" /> Registrasi Anggota
                        </a>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        </x-card>
    @else
        {{-- Mobile: kartu --}}
        <div class="space-y-2 md:hidden">
            @foreach ($anggotas as $a)
                <a href="{{ route('anggota.show', $a) }}" class="block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200/70 active:bg-gray-50">
                    <div class="flex items-start justify-between gap-3">
                        @if ($a->foto_path)
                            <img src="{{ route('anggota.foto', $a) }}" alt="Foto {{ $a->nama }}" loading="lazy" class="h-12 w-12 shrink-0 rounded-xl object-cover">
                        @endif
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-gray-900">{{ $a->nama }}</p>
                            <p class="font-mono text-sm text-gray-500">{{ $a->nik_masked }}</p>
                        </div>
                        <x-icon name="chevron-right" class="mt-1 h-5 w-5 shrink-0 text-gray-300" />
                    </div>
                    <p class="mt-2 text-xs text-gray-500">{{ $a->wilayahLabel() }} · oleh {{ $a->inputBy?->name }}</p>
                    <p class="mt-1 text-xs text-gray-500">TPS: {{ $a->tps ?? '-' }}</p>
                </a>
            @endforeach
        </div>

        {{-- Desktop: tabel --}}
        <x-card :padding="false" class="hidden overflow-hidden md:block">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">NIK</th>
                            <th class="px-4 py-3">No HP</th>
                            <th class="px-4 py-3">Wilayah</th>
                            <th class="px-4 py-3">TPS</th>
                            <th class="px-4 py-3">Penginput</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($anggotas as $a)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-semibold text-gray-900">
                                    <a href="{{ route('anggota.show', $a) }}" class="flex items-center gap-3 hover:text-red-700">
                                        @if ($a->foto_path)
                                            <img src="{{ route('anggota.foto', $a) }}" alt="Foto {{ $a->nama }}" loading="lazy" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                                        @endif
                                        {{ $a->nama }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 font-mono text-gray-600">{{ $a->nik_masked }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $a->no_hp ?: '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">
                                    {{ $a->wilayahLabel() }}
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $a->tps ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $a->inputBy?->name }}<br><span class="text-xs text-gray-400">{{ $a->created_at->translatedFormat('d M Y') }}</span></td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('anggota.show', $a) }}" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" title="Detail"><x-icon name="eye" class="h-5 w-5" /></a>
                                        @can('update', $a)
                                            <a href="{{ route('anggota.edit', $a) }}" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" title="Ubah"><x-icon name="pencil" class="h-5 w-5" /></a>
                                        @endcan
                                        @can('delete', $a)
                                            <x-confirm-delete :action="route('anggota.destroy', $a)" title="Hapus anggota?" :message="'Data '.$a->nama.' akan dihapus dan akun loginnya dinonaktifkan.'">
                                                <button type="button" class="rounded-lg p-2 text-red-500 hover:bg-red-50" title="Hapus"><x-icon name="trash" class="h-5 w-5" /></button>
                                            </x-confirm-delete>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="mt-4">{{ $anggotas->onEachSide(1)->links() }}</div>
    @endif
</x-app-layout>
