<x-app-layout title="Ganti Password">
    <x-page-header title="Ganti Password" />

    <div class="max-w-lg">
        @if ($forced)
            <div class="mb-4 flex gap-3 rounded-xl bg-amber-50 px-4 py-3 text-amber-800 ring-1 ring-amber-200">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0" />
                <p class="text-sm">Anda masih memakai password sementara. Buat password baru dulu sebelum melanjutkan.</p>
            </div>
        @endif

        <x-card>
            <form method="POST" action="{{ route('password.change.update') }}" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                @method('PUT')
                <x-field type="password" label="Password lama" name="current_password" autocomplete="current-password" required
                         :hint="$forced ? 'Password yang diberikan koordinator.' : null" />
                <x-field type="password" label="Password baru" name="password" autocomplete="new-password" required
                         hint="Minimal 6 karakter, kombinasi huruf dan angka." />
                <x-field type="password" label="Ulangi password baru" name="password_confirmation" autocomplete="new-password" required />
                <x-submit-button>Simpan Password</x-submit-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
