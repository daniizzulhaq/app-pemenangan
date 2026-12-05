<x-app-layout title="Master RT/TPS">
    <x-page-header title="Master Wilayah" subtitle="Kelola RT / TPS" />
    @include('wilayah._tabs')

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Tambah RT / TPS">
            <form method="POST" action="{{ route('admin.wilayah.rt.store') }}" class="space-y-3" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <x-select name="desa_id" label="Desa" required>
                    <option value="">— Pilih desa —</option>
                    @foreach ($desas as $d)
                        <option value="{{ $d->id }}" @selected(old('desa_id', $filters['desa_id'] ?? null) == $d->id)>{{ $d->nama }} (Kec. {{ $d->kecamatan->nama }})</option>
                    @endforeach
                </x-select>
                <x-field label="Nama RT / TPS" name="nama" required hint='Contoh: "RT 01 / RW 02" atau "TPS 05".' />
                <x-submit-button class="sm:w-full">Tambah</x-submit-button>
            </form>
        </x-card>

        <x-card :padding="false" class="lg:col-span-2">
            <x-slot:header>
                <form method="GET" class="grid w-full grid-cols-1 gap-2 sm:grid-cols-3">
                    <select name="kecamatan_id" onchange="this.form.desa_id.value=''; this.form.submit()" aria-label="Kecamatan" class="min-h-10 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                        <option value="">Semua kecamatan</option>
                        @foreach ($kecamatans as $k)
                            <option value="{{ $k->id }}" @selected(($filters['kecamatan_id'] ?? null) == $k->id)>{{ $k->nama }}</option>
                        @endforeach
                    </select>
                    <select name="desa_id" onchange="this.form.submit()" aria-label="Desa" class="min-h-10 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                        <option value="">Semua desa</option>
                        @foreach ($desas as $d)
                            <option value="{{ $d->id }}" @selected(($filters['desa_id'] ?? null) == $d->id)>{{ $d->nama }}</option>
                        @endforeach
                    </select>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari RT/TPS" aria-label="Cari RT/TPS"
                           class="min-h-10 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                </form>
            </x-slot:header>
            @forelse ($rts as $rt)
                @include('wilayah._row', [
                    'nama' => $rt->nama,
                    'info' => 'Desa '.$rt->desa->nama.', Kec. '.$rt->desa->kecamatan->nama.' · '.number_format($rt->anggotas_count, 0, ',', '.').' anggota',
                    'updateUrl' => route('admin.wilayah.rt.update', $rt),
                    'deleteUrl' => route('admin.wilayah.rt.destroy', $rt),
                    'deleteMessage' => 'Hanya bisa dihapus bila tidak memiliki akun atau anggota.',
                    'hidden' => ['desa_id' => $rt->desa_id],
                ])
            @empty
                <x-empty-state title="Belum ada RT/TPS" icon="map" />
            @endforelse
        </x-card>
    </div>
    <div class="mt-4">{{ $rts->links() }}</div>
</x-app-layout>
