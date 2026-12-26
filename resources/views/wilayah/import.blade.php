<x-app-layout title="Import Wilayah">
    <x-page-header title="Master Wilayah" subtitle="Import dari Excel" />
    @include('wilayah._tabs')

    <div class="grid max-w-4xl gap-4 lg:grid-cols-2">
        <x-card title="Upload File">
            <form method="POST" action="{{ route('admin.wilayah.import.store') }}" enctype="multipart/form-data" class="space-y-4" x-data="{ loading: false, name: '' }" @submit="loading = true">
                @csrf
                <label class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-gray-300 px-4 py-8 text-center hover:border-red-400 hover:bg-red-50/40">
                    <x-icon name="upload" class="h-8 w-8 text-gray-400" />
                    <span class="mt-2 text-sm font-semibold text-gray-700" x-text="name || 'Pilih file Excel (.xlsx, .xls, .csv)'">Pilih file Excel (.xlsx, .xls, .csv)</span>
                    <span class="mt-1 text-xs text-gray-500">Maksimal 5 MB</span>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="sr-only" @change="name = $event.target.files[0]?.name || ''">
                </label>
                @error('file')<p class="text-sm font-medium text-red-600">{{ $message }}</p>@enderror
                <x-submit-button class="sm:w-full" loading-text="Mengimpor...">Import Wilayah</x-submit-button>
            </form>
        </x-card>

        <x-card title="Format File">
            <p class="text-sm text-gray-600">Baris pertama adalah judul kolom. Satu baris = satu RT/RW dengan TPS terpisah.</p>
            <div class="mt-3 overflow-x-auto rounded-xl ring-1 ring-gray-200">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left"><tr><th class="px-3 py-2">KECAMATAN</th><th class="px-3 py-2">DESA</th><th class="px-3 py-2">RT/RW</th><th class="px-3 py-2">TPS</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 text-gray-600">
                        <tr><td class="px-3 py-2">BELIK</td><td class="px-3 py-2">BULAKAN</td><td class="px-3 py-2">01/01</td><td class="px-3 py-2">1</td></tr>
                        <tr><td class="px-3 py-2">BELIK</td><td class="px-3 py-2">BULAKAN</td><td class="px-3 py-2">01/02</td><td class="px-3 py-2">2</td></tr>
                    </tbody>
                </table>
            </div>
            <ul class="mt-3 list-inside list-disc space-y-1 text-xs text-gray-500">
                <li>Ganti nama desa contoh di template dengan nama desa yang sebenarnya sebelum import.</li>
                <li>RT/RW dengan nama dan desa yang sama tidak diduplikasi; TPS yang diisi akan diperbarui.</li>
                <li>TPS boleh kosong dan tidak menghapus TPS lama. Format lama dengan kolom rt atau rt_tps tetap diterima.</li>
                <li>Kolom DESA / RT/RW boleh kosong untuk menambah kecamatan/desa saja.</li>
            </ul>
            <a href="{{ route('admin.wilayah.import.template') }}" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl px-4 text-sm font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">
                <x-icon name="download" class="h-5 w-5" /> Unduh Template
            </a>
        </x-card>
    </div>
</x-app-layout>
