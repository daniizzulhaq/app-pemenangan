<x-app-layout title="Ubah Akun">
    <x-page-header title="Ubah Akun" :subtitle="$akun->roleEnum()?->label()" :back="route('akun.show', $akun)" />

    <div class="max-w-2xl">
        <x-card>
            <form method="POST" action="{{ route('akun.update', $akun) }}" enctype="multipart/form-data" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                @method('PUT')
                <x-field label="Nama lengkap" name="name" :value="$akun->name" required />
                <x-field type="date" label="Tanggal lahir (opsional)" name="tanggal_lahir" :value="$akun->tanggal_lahir?->format('Y-m-d')" :max="now('Asia/Jakarta')->toDateString()" />
                <x-foto-akun :url="$akun->foto_path ? route('akun.foto', $akun) : null" :nama="$akun->name" />
                <x-foto-ktp :url="$akun->foto_ktp_path ? route('akun.foto-ktp', $akun) : null" :nama="$akun->name" />
                <x-field type="tel" label="Nomor HP / WhatsApp" name="no_hp" :value="$akun->no_hp" inputmode="numeric" maxlength="13" required
                         hint="Mengubah nomor HP juga mengubah username login." x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 13)" />
                <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600">
                    Wilayah: <strong>{{ $akun->wilayahLabel() }}</strong>
                </div>
                <div class="flex flex-col-reverse gap-2 pt-2 sm:flex-row">
                    <a href="{{ route('akun.show', $akun) }}" class="inline-flex min-h-12 items-center justify-center rounded-xl px-5 font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Batal</a>
                    <x-submit-button>Simpan</x-submit-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
