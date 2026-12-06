<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" :subtitle="'Halo, '.auth()->user()->name" />

    <form method="POST" action="{{ route('foto-profil.update') }}" enctype="multipart/form-data"
          class="mb-5 max-w-2xl rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5"
          x-data="{ loading: false, dipilih: false }" @foto-dipilih="dipilih = $event.detail.dipilih" @submit="loading = true">
        @csrf
        @method('PATCH')
        <x-foto-akun :url="auth()->user()->foto_path ? route('akun.foto', auth()->user()) : null" :nama="auth()->user()->name" required />
        <div x-show="dipilih" x-cloak class="mt-4">
            <x-submit-button>Simpan Foto</x-submit-button>
        </div>
    </form>

    {{-- Breadcrumb drill-down --}}
    @if (count($breadcrumbs) > 0)
        <nav class="mb-4 flex flex-wrap items-center gap-1 text-sm" aria-label="Wilayah">
            @foreach ($breadcrumbs as $crumb)
                @if (! $loop->first)<x-icon name="chevron-right" class="h-4 w-4 text-gray-400" />@endif
                @if ($loop->last)
                    <span class="rounded-lg bg-red-50 px-2 py-1 font-semibold text-red-700">{{ $crumb['label'] }}</span>
                @else
                    <a href="{{ route('dashboard', $crumb['params']) }}" class="rounded-lg px-2 py-1 font-medium text-gray-600 hover:bg-gray-100">{{ $crumb['label'] }}</a>
                @endif
            @endforeach
        </nav>
    @endif

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat-card label="Total Anggota" :value="$stats['total']" icon="users" tone="red" />
        <x-stat-card label="Input Hari Ini" :value="$stats['hari_ini']" icon="bolt" tone="amber" />
        <x-stat-card label="Input Minggu Ini" :value="$stats['minggu_ini']" icon="calendar" tone="sky" />
        <x-stat-card label="Koordinator di Bawah" :value="$stats['koordinator']" icon="user-group" tone="gray" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-5">
        <x-card :title="$rekap['judul']" :padding="false" class="lg:col-span-3">
            @if ($rekap['rows']->isEmpty())
                <x-empty-state title="Belum ada data" icon="map">Belum ada wilayah atau data di tingkat ini.</x-empty-state>
            @else
                @php $max = max(1, $rekap['rows']->max('total')); @endphp
                <ul class="divide-y divide-gray-100">
                    @foreach ($rekap['rows'] as $row)
                        <li>
                            @if ($row['drill'])
                                <a href="{{ route('dashboard', $row['drill']) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 sm:px-5">
                                    @include('dashboard._rekap-row')
                                    <x-icon name="chevron-right" class="h-5 w-5 shrink-0 text-gray-300" />
                                </a>
                            @else
                                <div class="flex items-center gap-3 px-4 py-3 sm:px-5">@include('dashboard._rekap-row')</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Koordinator Paling Aktif" :padding="false" class="lg:col-span-2">
            <x-slot:header><x-icon name="trophy" class="h-5 w-5 text-amber-500" /></x-slot:header>
            @if ($ranking->isEmpty())
                <x-empty-state title="Belum ada input" icon="trophy">Ranking muncul setelah ada data anggota.</x-empty-state>
            @else
                <ol class="divide-y divide-gray-100">
                    @foreach ($ranking as $i => $k)
                        <li class="flex items-center gap-3 px-4 py-3 sm:px-5">
                            <span @class([
                                'grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-bold',
                                'bg-amber-400 text-white' => $i === 0,
                                'bg-gray-400 text-white' => $i === 1,
                                'bg-orange-400 text-white' => $i === 2,
                                'bg-gray-100 text-gray-500' => $i > 2,
                            ])>{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $k->name }}</p>
                                <p class="truncate text-xs text-gray-500">{{ $k->roleEnum()?->shortLabel() }} · {{ $k->rt?->nama ?? $k->desa?->nama ?? $k->kecamatan?->nama ?? 'Kabupaten' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold tabular-nums">{{ number_format($k->total_input, 0, ',', '.') }}</p>
                                <p class="text-xs text-gray-500">+{{ $k->input_minggu_ini }} minggu ini</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-card>
    </div>

    <x-card title="Input Terbaru" :padding="false" class="mt-4">
        <x-slot:header>
            <a href="{{ route('anggota.index', array_filter(\Illuminate\Support\Arr::only($focus, ['kecamatan_id', 'desa_id', 'rt_id']))) }}" class="text-sm font-semibold text-red-700 hover:underline">Lihat semua</a>
        </x-slot:header>
        @if ($terbaru->isEmpty())
            <x-empty-state title="Belum ada anggota">
                Data anggota yang baru diinput akan muncul di sini.
                @can('create', App\Models\Anggota::class)
                    <x-slot:action>
                        <a href="{{ route('anggota.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-red-600 px-4 text-sm font-semibold text-white"><x-icon name="plus" class="h-5 w-5" /> Input Anggota</a>
                    </x-slot:action>
                @endcan
            </x-empty-state>
        @else
            <ul class="divide-y divide-gray-100">
                @foreach ($terbaru as $a)
                    <li>
                        <a href="{{ route('anggota.show', $a) }}" class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-gray-50 sm:px-5">
                            @if ($a->foto_path)
                                <img src="{{ route('anggota.foto', $a) }}" alt="Foto {{ $a->nama }}" loading="lazy" class="h-14 w-14 shrink-0 rounded-xl bg-gray-50 object-cover ring-1 ring-gray-200">
                            @else
                                <span aria-hidden="true" class="grid h-14 w-14 shrink-0 place-items-center rounded-xl bg-red-50 text-xl font-bold text-red-700">{{ mb_substr($a->nama, 0, 1) }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ $a->nama }}</p>
                                <p class="truncate text-xs text-gray-500">{{ $a->desa?->nama }} · {{ $a->rt?->nama }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-gray-400">{{ $a->created_at->diffForHumans() }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</x-app-layout>
