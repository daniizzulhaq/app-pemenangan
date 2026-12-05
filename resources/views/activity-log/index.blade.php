<x-app-layout title="Log Aktivitas">
    <x-page-header title="Log Aktivitas" subtitle="Catatan aksi penting pengguna." />

    <form method="GET" class="mb-4 grid gap-2 sm:grid-cols-[1fr_200px_auto]">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari keterangan / nama pengguna" aria-label="Cari"
               class="min-h-12 rounded-xl border-gray-300 text-base shadow-sm focus:border-red-500 focus:ring-red-500">
        <x-select name="action" aria-label="Jenis aksi" onchange="this.form.submit()">
            <option value="">Semua aksi</option>
            @foreach ($actions as $key => $label)
                <option value="{{ $key }}" @selected(($filters['action'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
        </x-select>
        <button class="min-h-12 rounded-xl bg-gray-900 px-4 text-sm font-semibold text-white">Cari</button>
    </form>

    <x-card :padding="false">
        @forelse ($logs as $log)
            <div class="flex items-start gap-3 border-b border-gray-100 px-4 py-3 last:border-0 sm:px-5">
                <span class="mt-0.5 shrink-0 rounded-md bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">{{ $actions[$log->action] ?? $log->action }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-gray-900">{{ $log->description }}</p>
                    <p class="mt-0.5 text-xs text-gray-500">
                        {{ $log->user?->name ?? 'Sistem' }} · {{ $log->created_at->translatedFormat('d M Y H:i') }} · {{ $log->ip_address }}
                    </p>
                </div>
            </div>
        @empty
            <x-empty-state title="Belum ada aktivitas" icon="clipboard" />
        @endforelse
    </x-card>
    <div class="mt-4">{{ $logs->onEachSide(1)->links() }}</div>
</x-app-layout>
