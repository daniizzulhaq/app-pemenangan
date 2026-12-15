@props([
    'kecamatans',
    'level' => 'rt',
    'selected' => [],
    'required' => false,
    'compact' => false,
    'showLabels' => false,
])
@php
    $sel = [
        'kecamatan' => old('kecamatan_id', $selected['kecamatan_id'] ?? ($kecamatans->count() === 1 ? $kecamatans->first()->id : null)),
        'desa' => old('desa_id', $selected['desa_id'] ?? null),
        'rt' => old('rt_id', $selected['rt_id'] ?? null),
    ];
    $config = [
        'kecamatan' => $sel['kecamatan'] ? (string) $sel['kecamatan'] : '',
        'desa' => $sel['desa'] ? (string) $sel['desa'] : '',
        'rt' => $sel['rt'] ? (string) $sel['rt'] : '',
        'urlDesa' => route('opsi-wilayah.desa'),
        'urlRt' => route('opsi-wilayah.rt'),
        'withDesa' => in_array($level, ['desa', 'rt']),
        'withRt' => $level === 'rt',
        'autoSelect' => ! $compact,
    ];
    $grid = match ($level) { 'rt' => 'sm:grid-cols-3', 'desa' => 'sm:grid-cols-2', default => '' };
@endphp
<div x-data="wilayahSelect(@js($config))" class="grid gap-3 {{ $compact ? 'grid-cols-1 '.$grid : $grid }}">
    <x-select name="kecamatan_id" :label="! $compact || $showLabels ? 'Kecamatan' : null" :required="$required" x-model="kecamatan" x-on:change="pilihKecamatan()" aria-label="Kecamatan">
        <option value="">{{ $compact ? 'Semua kecamatan' : '— Pilih kecamatan —' }}</option>
        @foreach ($kecamatans as $kec)
            <option value="{{ $kec->id }}">{{ $kec->nama }}</option>
        @endforeach
    </x-select>

    @if (in_array($level, ['desa', 'rt']))
        <x-select name="desa_id" :label="! $compact || $showLabels ? 'Desa/Kelurahan' : null" :required="$required" x-model="desa" x-on:change="pilihDesa()" ::disabled="!kecamatan || loadingDesa" aria-label="Desa/Kelurahan">
            <option value="" x-text="loadingDesa ? 'Memuat...' : '{{ $compact ? 'Semua desa/kelurahan' : '— Pilih desa/kelurahan —' }}'"></option>
            <template x-for="d in desas" :key="d.id">
                <option :value="String(d.id)" x-text="d.nama" :selected="String(d.id) === desa"></option>
            </template>
        </x-select>
    @endif

    @if ($level === 'rt')
        <x-select name="rt_id" :label="! $compact || $showLabels ? 'RT / TPS' : null" :required="$required" x-model="rt" ::disabled="!desa || loadingRt" aria-label="RT/TPS">
            <option value="" x-text="loadingRt ? 'Memuat...' : '{{ $compact ? 'Semua RT/TPS' : '— Pilih RT/TPS —' }}'"></option>
            <template x-for="r in rts" :key="r.id">
                <option :value="String(r.id)" x-text="r.nama" :selected="String(r.id) === rt"></option>
            </template>
        </x-select>
    @endif
</div>
