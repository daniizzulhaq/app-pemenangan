@props([
    'action',
    'method' => 'DELETE',
    'title' => 'Hapus data ini?',
    'message' => 'Tindakan ini tidak bisa dibatalkan.',
    'confirm' => 'Ya, Hapus',
    'tone' => 'red',
])
{{-- Tombol pemicu ada di $slot; dialog konfirmasi muncul sebelum form dikirim. --}}
<div x-data="{ open: false, loading: false }" class="inline">
    <span @click="open = true">{{ $slot }}</span>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" @keydown.escape.window="open = false">
            <div x-show="open" x-transition.opacity class="absolute inset-0 bg-gray-900/50" @click="open = false"></div>
            <div x-show="open" x-transition class="relative w-full max-w-sm rounded-2xl bg-white p-5 shadow-xl" role="dialog" aria-modal="true">
                <div class="flex gap-3">
                    <span @class([
                        'grid h-10 w-10 shrink-0 place-items-center rounded-full',
                        'bg-red-100 text-red-600' => $tone === 'red',
                        'bg-amber-100 text-amber-600' => $tone !== 'red',
                    ])>
                        <x-icon name="warning" class="h-5 w-5" />
                    </span>
                    <div>
                        <h3 class="font-semibold text-gray-900">{{ $title }}</h3>
                        <p class="mt-1 text-sm text-gray-600">{{ $message }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ $action }}" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end" @submit="loading = true">
                    @csrf
                    @method($method)
                    <button type="button" @click="open = false" class="min-h-11 rounded-xl px-4 font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Batal</button>
                    <button type="submit" :disabled="loading" @class([
                        'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 font-semibold text-white disabled:opacity-60',
                        'bg-red-600 hover:bg-red-700' => $tone === 'red',
                        'bg-amber-600 hover:bg-amber-700' => $tone !== 'red',
                    ])>
                        <svg x-show="loading" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"/></svg>
                        {{ $confirm }}
                    </button>
                </form>
            </div>
        </div>
    </template>
</div>
