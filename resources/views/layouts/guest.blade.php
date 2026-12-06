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
<body class="min-h-screen bg-gradient-to-b from-red-700 via-red-600 to-red-50 font-sans text-gray-900 antialiased">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-6 flex flex-col items-center text-center">
                <div class="overflow-hidden rounded-3xl bg-white p-2 shadow-lg ring-4 ring-white/30">
                    <img src="{{ asset('images/logo.jpg') }}" alt="Logo {{ config('app.name') }}" class="h-28 w-36 object-contain">
                </div>
                <h1 class="mt-4 text-lg font-bold text-white">Pendataan Tim Pemenangan</h1>
                <p class="mt-1 text-sm font-semibold text-red-100">KONCONE DEDE PEMALANG</p>
            </div>
            <div class="rounded-3xl bg-white p-6 shadow-xl">
                {{ $slot }}
            </div>
        </div>
    </main>
</body>
</html>
