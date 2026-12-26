<x-app-layout title="Master RT/RW dan TPS">
    <x-page-header title="Master Wilayah" subtitle="Kelola RT/RW dan TPS" />
    @include('wilayah._tabs')

    <div class="grid gap-4 lg:grid-cols-3">
        <x-card title="Tambah RT/RW dan TPS">
            <form method="POST" action="{{ route('admin.wilayah.rt.store') }}" class="space-y-3" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                <x-select name="desa_id" label="Desa" required>
                    <option value="">— Pilih desa —</option>
                    @foreach ($desas as $d)
                        <option value="{{ $d->id }}" @selected(old('desa_id', $filters['desa_id'] ?? null) == $d->id)>{{ $d->nama }} (Kec. {{ $d->kecamatan->nama }})</option>
                    @endforeach
                </x-select>
                <x-field label="RT/RW" name="nama" required hint='Contoh: "01/02" atau "RT 01 / RW 02".' />
                <x-field label="TPS (opsional)" name="no_tps" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Contoh: 1" />
                <x-submit-button class="sm:w-full">Tambah</x-submit-button>
            </form>
        </x-card>

        <x-card :padding="false" class="lg:col-span-2">
            <x-slot:header>
                <form method="GET" class="grid w-full grid-cols-1 gap-2 sm:grid-cols-2">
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
                    <input name="no_tps" value="{{ $filters['no_tps'] ?? '' }}" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Filter TPS" aria-label="Filter TPS"
                           class="min-h-10 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
                    <button class="min-h-10 rounded-lg bg-red-600 px-3 text-sm font-semibold text-white">Terapkan Filter</button>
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
                    'tpsField' => true,
                    'tpsValue' => $rt->no_tps,
                ])
            @empty
                <x-empty-state title="Belum ada RT/TPS" icon="map" />
            @endforelse
        </x-card>
    </div>
    <div class="mt-4">{{ $rts->links() }}</div>
</x-app-layout>
