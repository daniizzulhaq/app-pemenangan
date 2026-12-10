@php
    $user = auth()->user();
    $mobileItems = array_values(array_filter($navItems, fn ($i) => $i['mobile']));
    $moreItems = array_values(array_filter($navItems, fn ($i) => ! $i['mobile']));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#dc2626">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 font-sans text-gray-900 antialiased" x-data="{ menu: false }">
    {{-- Sidebar desktop --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-gray-200 bg-white lg:flex">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 border-b border-gray-100 px-5 py-4">
            <img src="{{ asset('images/logo.jpg') }}" alt="Logo" class="h-11 w-14 rounded-lg object-contain">
            <div class="leading-tight">
                <p class="font-bold text-red-700">{{ config('app.name') }}</p>
                <p class="text-xs font-semibold text-gray-500">kekancan guyub rukun lan migunane</p>
            </div>
        </a>
        <nav class="flex-1 space-y-1 overflow-y-auto p-3">
            @foreach ($navItems as $item)
                @php $active = request()->routeIs($item['active']); @endphp
                <a href="{{ route($item['route']) }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition',
                    'bg-red-50 text-red-700' => $active,
                    'text-gray-600 hover:bg-gray-50 hover:text-gray-900' => ! $active,
                ])>
                    <x-icon :name="$item['icon']" class="h-5 w-5" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-gray-100 p-3">
            <div class="mb-2 rounded-xl bg-gray-50 px-3 py-2.5">
                <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
                <p class="truncate text-xs text-gray-500">{{ $user->roleEnum()?->label() }}</p>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-gray-600 hover:bg-gray-50 hover:text-red-700">
                    <x-icon name="logout" class="h-5 w-5" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Header mobile --}}
    <header class="sticky top-0 z-20 flex items-center justify-between gap-3 bg-red-600 px-4 py-3 text-white shadow lg:hidden">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
            <img src="{{ asset('images/logo.jpg') }}" alt="Logo" class="h-9 w-11 rounded-md bg-white object-contain">
            <div class="min-w-0 leading-tight">
                <p class="truncate text-sm font-bold">{{ config('app.name') }}</p>
                <p class="truncate text-xs font-semibold text-red-100">kekancan guyub rukun lan migunane</p>
                <p class="truncate text-xs text-red-100">{{ $user->name }} · {{ $user->roleEnum()?->shortLabel() }}</p>
            </div>
        </a>
        <button type="button" @click="menu = true" class="rounded-lg p-2 hover:bg-red-700" aria-label="Menu">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
    </header>

    <main class="pb-28 lg:pb-10 lg:pl-64">
        <div class="mx-auto max-w-6xl px-4 py-5 sm:px-6 lg:py-8">
            <x-flash />
            {{ $slot }}
        </div>
    </main>

    {{-- Bottom nav mobile --}}
    <nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-gray-200 bg-white lg:hidden" aria-label="Menu utama">
        <div class="mx-auto flex max-w-md items-stretch justify-around">
            @foreach ($mobileItems as $item)
                @php $active = request()->routeIs($item['active']); @endphp
                @if ($item['primary'] ?? false)
                    <a href="{{ route($item['route']) }}" class="flex flex-1 flex-col items-center justify-center py-1.5">
                        <span class="-mt-6 grid h-14 w-14 place-items-center rounded-full bg-red-600 text-white shadow-lg ring-4 ring-white">
                            <x-icon :name="$item['icon']" class="h-7 w-7" />
                        </span>
                        <span class="mt-0.5 text-[11px] font-semibold text-red-700">Input</span>
                    </a>
                @else
                    <a href="{{ route($item['route']) }}" @class([
                        'flex min-h-16 flex-1 flex-col items-center justify-center gap-1 text-[11px] font-semibold',
                        'text-red-600' => $active,
                        'text-gray-500' => ! $active,
                    ])>
                        <x-icon :name="$item['icon']" class="h-6 w-6" />
                        {{ \Illuminate\Support\Str::of($item['label'])->replace(['Data ', 'Kelola '], '') }}
                    </a>
                @endif
            @endforeach
            <button type="button" @click="menu = true" class="flex min-h-16 flex-1 flex-col items-center justify-center gap-1 text-[11px] font-semibold text-gray-500">
                <x-icon name="menu" class="h-6 w-6" /> Lainnya
            </button>
        </div>
    </nav>

    {{-- Menu lainnya (mobile) --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-40 lg:hidden" @keydown.escape.window="menu = false">
        <div x-show="menu" x-transition.opacity class="absolute inset-0 bg-gray-900/50" @click="menu = false"></div>
        <div x-show="menu" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
             class="pb-safe absolute inset-x-0 bottom-0 rounded-t-3xl bg-white p-4 shadow-xl">
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-gray-300"></div>
            <div class="mb-3 rounded-2xl bg-red-50 px-4 py-3">
                <p class="font-semibold text-gray-900">{{ $user->name }}</p>
                <p class="text-sm text-gray-600">{{ $user->roleEnum()?->label() }}</p>
            </div>
            <nav class="space-y-1">
                @foreach ($moreItems as $item)
                    <a href="{{ route($item['route']) }}" class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-semibold text-gray-700 hover:bg-gray-50">
                        <x-icon :name="$item['icon']" class="h-5 w-5 text-gray-500" /> {{ $item['label'] }}
                    </a>
                @endforeach
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="flex min-h-12 w-full items-center gap-3 rounded-xl px-3 font-semibold text-red-700 hover:bg-red-50">
                        <x-icon name="logout" class="h-5 w-5" /> Keluar
                    </button>
                </form>
            </nav>
        </div>
    </div>
</body>
</html>
