<x-guest-layout title="Masuk">
    <h2 class="text-xl font-bold text-gray-900">Masuk</h2>
    <p class="mt-1 text-sm text-gray-500">Gunakan username & password dari koordinator Anda.</p>

    @if (session('status'))
        <div class="mt-4 rounded-xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4" x-data="{ loading: false, show: false }" @submit="loading = true">
        @csrf
        <x-field label="Username" name="username" autocomplete="username" autofocus required
                 hint="Koordinator: nomor HP. Anggota: NIK." autocapitalize="none" />

        <div>
            <label for="password" class="mb-1.5 block text-sm font-semibold text-gray-700">Password <span class="text-red-600">*</span></label>
            <div class="relative">
                <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password"
                       class="block min-h-12 w-full rounded-xl border-gray-300 pr-12 text-base shadow-sm focus:border-red-500 focus:ring-red-500">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 grid w-12 place-items-center text-gray-400 hover:text-gray-600" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                    <x-icon name="eye" class="h-5 w-5" />
                </button>
            </div>
            @error('password')<p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-600">
            <input type="checkbox" name="remember" class="h-5 w-5 rounded border-gray-300 text-red-600 focus:ring-red-500">
            Ingat saya di perangkat ini
        </label>

        <x-submit-button class="sm:w-full" loading-text="Memeriksa...">Masuk</x-submit-button>

        <p class="text-center text-xs text-gray-500">Lupa password? Minta koordinator Anda untuk reset.</p>
    </form>
</x-guest-layout>
