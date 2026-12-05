@php
    $types = [
        'success' => ['bg-green-50 text-green-800 ring-green-200', 'check'],
        'error' => ['bg-red-50 text-red-800 ring-red-200', 'warning'],
        'warning' => ['bg-amber-50 text-amber-800 ring-amber-200', 'warning'],
        'info' => ['bg-sky-50 text-sky-800 ring-sky-200', 'info'],
    ];
@endphp
@foreach ($types as $key => [$classes, $icon])
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" x-transition
             class="mb-4 flex items-start gap-3 rounded-xl px-4 py-3 ring-1 {{ $classes }}" role="alert">
            <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0" />
            <p class="flex-1 text-sm font-medium">{{ session($key) }}</p>
            <button type="button" @click="show = false" class="shrink-0 opacity-60 hover:opacity-100" aria-label="Tutup">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach
@if ($errors->any() && ! ($hideErrorSummary ?? false))
    <div class="mb-4 flex items-start gap-3 rounded-xl bg-red-50 px-4 py-3 text-red-800 ring-1 ring-red-200" role="alert">
        <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0" />
        <p class="text-sm font-medium">Periksa kembali isian Anda. {{ $errors->count() > 1 ? 'Ada '.$errors->count().' kesalahan.' : $errors->first() }}</p>
    </div>
@endif
