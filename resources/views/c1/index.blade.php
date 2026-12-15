<x-app-layout title="Upload C1">
    <x-page-header title="Upload C1" :subtitle="number_format($uploads->total(), 0, ',', '.').' foto C1 desa dan RT/TPS'">
        <x-slot:actions>
            @can('create', App\Models\C1Upload::class)
                <a href="{{ route('c1.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-red-700">
                    <x-icon name="upload" class="h-5 w-5" /> Upload Foto C1
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('c1.index') }}" class="mb-5 rounded-2xl bg-white p-4 ring-1 ring-gray-200">
        <p class="mb-3 text-sm font-semibold text-gray-900">Filter wilayah</p>
        <x-wilayah-select :kecamatans="$kecamatans" :selected="$filters" compact show-labels />
        <div class="mt-3 flex justify-end gap-2">
            <a href="{{ route('c1.index') }}" class="min-h-11 rounded-xl px-4 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-100">Reset</a>
            <button type="submit" class="min-h-11 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Terapkan Filter</button>
        </div>
    </form>

    @if ($uploads->isEmpty())
        <x-card>
            <x-empty-state :title="collect($filters)->filter()->isNotEmpty() ? 'Foto C1 tidak ditemukan' : 'Belum ada foto C1'">
                {{ collect($filters)->filter()->isNotEmpty() ? 'Coba ubah atau reset filter wilayah.' : 'Unggah foto C1 untuk setiap RT/TPS di desa Anda.' }}
            </x-empty-state>
        </x-card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($uploads as $upload)
                <article class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200">
                    <a href="{{ route('c1.foto', $upload) }}" target="_blank" rel="noopener" aria-label="Lihat foto C1 {{ $upload->rt->nama }}, {{ $upload->desa->nama }}">
                        <img src="{{ route('c1.foto', $upload) }}" alt="Foto C1 {{ $upload->rt->nama }}, {{ $upload->desa->nama }}" loading="lazy" class="h-56 w-full bg-gray-100 object-contain">
                    </a>
                    <div class="space-y-2 p-4">
                        <div>
                            <h2 class="font-semibold text-gray-900">{{ $upload->rt->nama }}</h2>
                            <p class="text-sm text-gray-700">{{ $upload->desa->nama }}</p>
                            <p class="text-xs text-gray-500">Kec. {{ $upload->desa->kecamatan->nama }}</p>
                        </div>
                        @if ($upload->catatan)
                            <p class="break-words text-sm text-gray-600">{{ $upload->catatan }}</p>
                        @endif
                        <p class="text-xs text-gray-500">{{ $upload->uploader?->name }} · {{ $upload->created_at->translatedFormat('d M Y H:i') }}</p>
                        <div class="flex gap-2 pt-1">
                            <a href="{{ route('c1.foto', $upload) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-red-50 px-3 text-sm font-semibold text-red-700 hover:bg-red-100"><x-icon name="eye" class="h-4 w-4" /> Lihat Foto</a>
                            <a href="{{ route('c1.foto', ['c1' => $upload, 'download' => 1]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-3 text-sm font-semibold text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50"><x-icon name="download" class="h-4 w-4" /> Unduh</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-4">{{ $uploads->onEachSide(1)->links() }}</div>
    @endif
</x-app-layout>
