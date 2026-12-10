{{-- Variabel: $anggota, $isKorte, $wilayahKorte, $kecamatans --}}
<div class="space-y-4">
    <x-field label="NIK" name="nik" :value="$anggota->nik" inputmode="numeric" pattern="\d{16}" maxlength="16" autocomplete="off" required
             hint="16 digit angka sesuai KTP." x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 16)" />
    <x-field label="Nama lengkap" name="nama" :value="$anggota->nama" autocomplete="off" autocapitalize="words" required />
    <x-field type="date" label="Tanggal lahir (opsional)" name="tanggal_lahir" :value="$anggota->tanggal_lahir?->format('Y-m-d')" :max="now('Asia/Jakarta')->toDateString()" />
    <div x-data="{ preview: null, destroy() { if (this.preview) URL.revokeObjectURL(this.preview) } }">
        <label for="foto" class="mb-1.5 block text-sm font-semibold text-gray-700">Foto anggota <span class="font-normal text-gray-500">(opsional)</span></label>
        <div class="mb-3">
            <template x-if="preview">
                <img :src="preview" alt="Pratinjau foto anggota" class="h-32 w-32 rounded-xl object-cover ring-1 ring-gray-200">
            </template>
            @if ($anggota->foto_path)
                <img x-show="!preview" src="{{ route('anggota.foto', $anggota) }}" alt="Foto {{ $anggota->nama }}" class="h-32 w-32 rounded-xl object-cover ring-1 ring-gray-200">
            @endif
        </div>
        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" aria-describedby="foto-hint{{ $errors->has('foto') ? ' foto-error' : '' }}" @error('foto') aria-invalid="true" @enderror
               @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
               class="block w-full min-w-0 rounded-xl border border-gray-300 bg-white p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:font-semibold file:text-gray-700 focus:border-red-500 focus:ring-red-500">
        <p id="foto-hint" class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP, maksimal 2 MB. {{ $anggota->foto_path ? 'Pilih foto baru untuk mengganti foto lama.' : 'Pilih foto dari galeri atau kamera perangkat.' }}</p>
        @error('foto')<p id="foto-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div x-data="{ preview: null, destroy() { if (this.preview) URL.revokeObjectURL(this.preview) } }">
        <label for="foto_ktp" class="mb-1.5 block text-sm font-semibold text-gray-700">Foto KTP <span class="font-normal text-gray-500">(opsional)</span></label>
        <div class="mb-3">
            <template x-if="preview">
                <img :src="preview" alt="Pratinjau foto KTP" class="h-32 w-52 rounded-xl bg-gray-50 object-contain ring-1 ring-gray-200">
            </template>
            @if ($anggota->foto_ktp_path)
                <img x-show="!preview" src="{{ route('anggota.foto-ktp', $anggota) }}" alt="Foto KTP {{ $anggota->nama }}" class="h-32 w-52 rounded-xl bg-gray-50 object-contain ring-1 ring-gray-200">
            @endif
        </div>
        <input type="file" id="foto_ktp" name="foto_ktp" accept="image/jpeg,image/png,image/webp" aria-describedby="foto_ktp-hint{{ $errors->has('foto_ktp') ? ' foto_ktp-error' : '' }}" @error('foto_ktp') aria-invalid="true" @enderror
               @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null"
               class="block w-full min-w-0 rounded-xl border border-gray-300 bg-white p-2 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:font-semibold file:text-gray-700 focus:border-red-500 focus:ring-red-500">
        <p id="foto_ktp-hint" class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP, maksimal 2 MB. {{ $anggota->foto_ktp_path ? 'Pilih foto baru untuk mengganti foto KTP lama.' : 'Pastikan tulisan di KTP terbaca jelas.' }}</p>
        @error('foto_ktp')<p id="foto_ktp-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <x-field type="textarea" label="Alamat" name="alamat" :value="$anggota->alamat" required />
    <div class="grid grid-cols-2 gap-3">
        <x-field label="RT (opsional)" name="no_rt" :value="$anggota->no_rt" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Contoh: 001"
                 x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 3)" />
        <x-field label="RW (opsional)" name="no_rw" :value="$anggota->no_rw" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Contoh: 002"
                 x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 3)" />
    </div>
    <x-field type="tel" label="Nomor HP / WhatsApp" name="no_hp" :value="$anggota->no_hp" inputmode="numeric" maxlength="13" autocomplete="off"
             hint="Format 08xxxxxxxxxx. Dipakai untuk kirim akun via WhatsApp." x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 13)" />
    <x-field label="Nomor rekening (opsional)" name="no_rekening" :value="$anggota->no_rekening" inputmode="numeric" maxlength="50" autocomplete="off"
             hint="Boleh dikosongkan jika belum ada nomor rekening." x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 50)" />

    <div>
        <p class="mb-1.5 text-sm font-semibold text-gray-700">Wilayah <span class="text-red-600">*</span></p>
        @if ($isKorte)
            <div class="flex items-center gap-2 rounded-xl bg-gray-100 px-4 py-3 text-sm text-gray-700">
                <x-icon name="map" class="h-5 w-5 shrink-0 text-gray-400" />
                {{ $wilayahKorte }}
            </div>
            <p class="mt-1 text-xs text-gray-500">Otomatis sesuai wilayah akun Anda.</p>
        @else
            <x-wilayah-select :kecamatans="$kecamatans" :level="$wilayahLevel" :selected="$anggota->only(['kecamatan_id', 'desa_id', 'rt_id'])" required />
            @if ($wilayahLevel === 'kecamatan')
                <p class="mt-1 text-xs text-gray-500">Desa/kelurahan dilengkapi Korcam, lalu RT/TPS dilengkapi Kordes.</p>
            @elseif ($wilayahLevel === 'desa')
                <p class="mt-1 text-xs text-gray-500">RT/TPS dilengkapi Kordes.</p>
            @endif
        @endif
    </div>
</div>
