<x-app-layout title="Master Kecamatan">
    <x-page-header title="Master Wilayah" subtitle="Kabupaten Pemalang · Kelola kecamatan" />
    @include('wilayah._tabs')

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Tambah Kecamatan">
            <form method="POST" action="{{ route('admin.wilayah.kecamatan.store') }}" class="space-y-3" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <x-field label="Nama kecamatan" name="nama" required />
                <x-submit-button class="sm:w-full">Tambah</x-submit-button>
            </form>
        </x-card>

        <x-card :padding="false" class="lg:col-span-2">
            <x-slot:header>
                <form method="GET" class="w-full">
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari kecamatan" aria-label="Cari kecamatan"
                           class="min-h-10 w-full rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                </form>
            </x-slot:header>
            @forelse ($kecamatans as $kec)
                @include('wilayah._row', [
                    'nama' => $kec->nama,
                    'info' => $kec->desas_count.' desa · '.number_format($kec->anggotas_count, 0, ',', '.').' anggota',
                    'updateUrl' => route('admin.wilayah.kecamatan.update', $kec),
                    'deleteUrl' => route('admin.wilayah.kecamatan.destroy', $kec),
                    'deleteMessage' => 'Hanya bisa dihapus bila tidak memiliki desa, akun, atau anggota.',
                    'link' => ['Desa', route('admin.wilayah.desa.index', ['kecamatan_id' => $kec->id])],
                ])
            @empty
                <x-empty-state title="Belum ada kecamatan" icon="map">Tambahkan manual atau import dari Excel.</x-empty-state>
            @endforelse
        </x-card>
    </div>
    <div class="mt-4">{{ $kecamatans->links() }}</div>
</x-app-layout>
