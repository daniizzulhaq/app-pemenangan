@php
    $tabs = [
        ['Kecamatan', 'admin.wilayah.kecamatan.index'],
        ['Desa/Kelurahan', 'admin.wilayah.desa.index'],
        ['RT/RW dan TPS', 'admin.wilayah.rt.index'],
        ['Import Excel', 'admin.wilayah.import'],
    ];
@endphp
<div class="-mx-4 mb-4 overflow-x-auto px-4">
    <nav class="flex w-max gap-1 rounded-xl bg-gray-100 p-1">
        @foreach ($tabs as [$label, $route])
            <a href="{{ route($route) }}" @class([
                'whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold',
                'bg-white text-red-700 shadow-sm' => request()->routeIs($route),
                'text-gray-600 hover:text-gray-900' => ! request()->routeIs($route),
            ])>{{ $label }}</a>
        @endforeach
    </nav>
</div>
