@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div class="flex min-w-0 items-center gap-2">
        @if ($back)
            <a href="{{ $back }}" class="-ml-2 rounded-full p-2 text-gray-500 hover:bg-gray-100" aria-label="Kembali">
                <x-icon name="chevron-left" class="h-5 w-5" />
            </a>
        @endif
        <div class="min-w-0">
            <h1 class="truncate text-xl font-bold text-gray-900 sm:text-2xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-0.5 text-sm text-gray-500">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</div>
