@props(['url' => null, 'nama' => 'akun', 'required' => false])
<div x-data="{ preview: null, destroy() { if (this.preview) URL.revokeObjectURL(this.preview) } }" class="flex flex-col gap-4 sm:flex-row sm:items-center">
    <div class="shrink-0">
        <template x-if="preview">
            <img :src="preview" alt="Pratinjau foto profil" class="h-40 w-32 rounded-2xl bg-gray-50 object-contain ring-1 ring-gray-200">
        </template>
        @if ($url)
            <a x-show="!preview" href="{{ $url }}" target="_blank" rel="noopener" aria-label="Lihat foto {{ $nama }} ukuran penuh">
                <img src="{{ $url }}" alt="Foto {{ $nama }}" class="h-40 w-32 rounded-2xl bg-gray-50 object-contain ring-1 ring-gray-200">
            </a>
        @else
            <div x-show="!preview" class="flex h-40 w-32 flex-col items-center justify-center gap-2 rounded-2xl bg-red-50 text-red-700">
                <span aria-hidden="true" class="text-4xl font-bold">{{ mb_substr($nama, 0, 1) }}</span>
                <span class="text-xs">Belum ada foto</span>
            </div>
        @endif
    </div>
    <div class="min-w-0 flex-1">
        <label for="foto" class="mb-2 block text-sm font-semibold text-gray-700">Foto profil{{ $required ? '' : ' (opsional)' }}</label>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" @required($required)
               aria-describedby="foto-hint{{ $errors->has('foto') ? ' foto-error' : '' }}" @error('foto') aria-invalid="true" @enderror
               @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null; $dispatch('foto-dipilih', { dipilih: !!preview })"
               class="block w-full min-w-0 rounded-xl border border-gray-300 bg-white p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-red-50 file:px-3 file:py-2 file:font-semibold file:text-red-700 focus:border-red-500 focus:ring-red-500">
        <p id="foto-hint" class="mt-2 text-xs text-gray-500">JPG, PNG, atau WebP, maksimal 2 MB.</p>
        @error('foto')<p id="foto-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
</div>
