<x-app-layout title="Upload Foto C1">
    <x-page-header title="Upload Foto C1" subtitle="Simpan foto C1 sesuai desa dan RT/TPS." :back="route('c1.index')" />

    <div class="max-w-2xl">
        <x-card>
            <form method="POST" action="{{ route('c1.store') }}" enctype="multipart/form-data" class="space-y-5"
                  x-data="{ loading: false, preview: null, destroy() { if (this.preview) URL.revokeObjectURL(this.preview) } }" @submit="loading = true">
                @csrf
                <x-wilayah-select :kecamatans="$kecamatans" :selected="$selected" required />
                @if (auth()->user()->hasRoleEnum(App\Enums\Role::Kordes))
                    <p class="text-xs text-gray-500">Unggahan hanya untuk RT/TPS di desa Anda.</p>
                @endif

                <div>
                    <label for="foto" class="mb-1.5 block text-sm font-semibold text-gray-700">Foto C1 <span class="text-red-600">*</span></label>
                    <template x-if="preview">
                        <img :src="preview" alt="Pratinjau foto C1" class="mb-3 max-h-80 w-full rounded-xl bg-gray-50 object-contain ring-1 ring-gray-200">
                    </template>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" required
                           aria-describedby="foto-hint{{ $errors->has('foto') ? ' foto-error' : '' }}" @error('foto') aria-invalid="true" @enderror
                           @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
                           class="block min-h-12 w-full min-w-0 rounded-xl border border-gray-300 bg-white p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:font-semibold file:text-gray-700">
                    <p id="foto-hint" class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP, maksimal 2 MB. Pastikan tulisan pada C1 terbaca jelas.</p>
                    @error('foto')<p id="foto-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>

                <x-field type="textarea" label="Catatan (opsional)" name="catatan" maxlength="500" placeholder="Contoh: C1 halaman 1" />
                <p class="text-xs text-gray-500">Untuk beberapa halaman C1, unggah setiap foto pada RT/TPS yang sama. Foto sebelumnya tetap tersimpan.</p>
                <x-submit-button loading-text="Mengunggah...">Upload Foto C1</x-submit-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
