@props(['url' => null, 'nama' => ''])
<div x-data="{ preview: null, destroy() { if (this.preview) URL.revokeObjectURL(this.preview) } }">
    <label for="foto_ktp" class="mb-1.5 block text-sm font-semibold text-gray-700">Foto KTP <span class="font-normal text-gray-500">(opsional)</span></label>
    <div class="mb-3">
        <template x-if="preview">
            <img :src="preview" alt="Pratinjau foto KTP" class="h-32 w-52 rounded-xl bg-gray-50 object-contain ring-1 ring-gray-200">
        </template>
        @if ($url)
            <a x-show="!preview" href="{{ $url }}" target="_blank" rel="noopener" class="inline-block" aria-label="Lihat foto KTP {{ $nama }} ukuran penuh">
                <img src="{{ $url }}" alt="Foto KTP {{ $nama }}" class="h-32 w-52 rounded-xl bg-gray-50 object-contain ring-1 ring-gray-200">
            </a>
        @endif
    </div>
    <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg,image/png,image/webp" aria-describedby="foto_ktp-hint{{ $errors->has('foto_ktp') ? ' foto_ktp-error' : '' }}" @error('foto_ktp') aria-invalid="true" @enderror
           @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
           class="block w-full min-w-0 rounded-xl border border-gray-300 bg-white p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:font-semibold file:text-gray-700 focus:border-red-500 focus:ring-red-500">
    <p id="foto_ktp-hint" class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP, maksimal 2 MB. {{ $url ? 'Pilih foto baru untuk mengganti foto KTP lama.' : 'Pastikan tulisan di KTP terbaca jelas.' }}</p>
    @error('foto_ktp')<p id="foto_ktp-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
