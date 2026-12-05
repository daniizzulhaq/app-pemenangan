<x-app-layout title="Master Desa/Kelurahan">
    <x-page-header title="Master Wilayah" subtitle="Kabupaten Pemalang · Kelola desa/kelurahan" />
    @include('wilayah._tabs')

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Tambah Desa/Kelurahan">
            <form method="POST" action="{{ route('admin.wilayah.desa.store') }}" class="space-y-3" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <x-select name="kecamatan_id" label="Kecamatan" required>
                    <option value="">— Pilih kecamatan —</option>
                    @foreach ($kecamatans as $k)
                        <option value="{{ $k->id }}" @selected(old('kecamatan_id', $filters['kecamatan_id'] ?? null) == $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </x-select>
                <x-field label="Nama desa/kelurahan" name="nama" required />
                <x-submit-button class="sm:w-full">Tambah</x-submit-button>
            </form>
        </x-card>

        <x-card :padding="false" class="lg:col-span-2">
            <x-slot:header>
                <form method="GET" class="grid w-full grid-cols-2 gap-2">
                    <select name="kecamatan_id" onchange="this.form.submit()" aria-label="Kecamatan" class="min-h-10 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                        <option value="">Semua kecamatan</option>
                        @foreach ($kecamatans as $k)
                            <option value="{{ $k->id }}" @selected(($filters['kecamatan_id'] ?? null) == $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari desa/kelurahan" aria-label="Cari desa/kelurahan"
                           class="min-h-10 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                </form>
            </x-slot:header>
            @forelse ($desas as $desa)
                @include('wilayah._row', [
                    'nama' => $desa->nama,
                    'info' => 'Kec. '.$desa->kecamatan->nama.' · '.$desa->rts_count.' RT/TPS · '.number_format($desa->anggotas_count, 0, ',', '.').' anggota',
                    'updateUrl' => route('admin.wilayah.desa.update', $desa),
                    'deleteUrl' => route('admin.wilayah.desa.destroy', $desa),
                    'deleteMessage' => 'Hanya bisa dihapus bila tidak memiliki RT, akun, atau anggota.',
                    'hidden' => ['kecamatan_id' => $desa->kecamatan_id],
                    'link' => ['RT', route('admin.wilayah.rt.index', ['kecamatan_id' => $desa->kecamatan_id, 'desa_id' => $desa->id])],
                ])
            @empty
                <x-empty-state title="Desa/kelurahan tidak ditemukan" icon="map">Ubah pencarian atau tambahkan desa/kelurahan melalui formulir di halaman ini.</x-empty-state>
            @endforelse
        </x-card>
    </div>
    <div class="mt-4">{{ $desas->links() }}</div>
</x-app-layout>
