@props(['label', 'value', 'icon' => 'users', 'tone' => 'red'])
@php
    $tones = [
        'red' => 'bg-red-50 text-red-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'gray' => 'bg-gray-100 text-gray-600',
    ];
@endphp
<div class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200/70">
    <div class="flex items-center gap-3">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['red'] }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
        <p class="text-xs font-medium leading-tight text-gray-500">{{ $label }}</p>
    </div>
    <p class="mt-3 text-2xl font-bold tabular-nums text-gray-900 sm:text-3xl">{{ number_format($value, 0, ',', '.') }}</p>
</div>
