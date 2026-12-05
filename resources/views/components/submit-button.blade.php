@props(['loadingText' => 'Menyimpan...'])
{{-- Harus berada di dalam form ber-x-data="{ loading: false }" @submit="loading = true" --}}
<button type="submit" :disabled="loading"
    {{ $attributes->merge(['class' => 'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-red-600 px-5 text-base font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-70 sm:w-auto']) }}>
    <svg x-show="loading" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
    <span x-show="!loading">{{ $slot }}</span>
    <span x-show="loading" x-cloak>{{ $loadingText }}</span>
</button>
