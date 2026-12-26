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
    <x-foto-ktp :url="$anggota->foto_ktp_path ? route('anggota.foto-ktp', $anggota) : null" :nama="$anggota->nama" />
    <x-field type="textarea" label="Alamat" name="alamat" :value="$anggota->alamat" required />
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <x-field label="RT (opsional)" name="no_rt" :value="$anggota->no_rt" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Contoh: 001"
                 x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 3)" />
        <x-field label="RW (opsional)" name="no_rw" :value="$anggota->no_rw" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Contoh: 002"
                 x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 3)" />
        <x-field label="TPS (opsional)" name="no_tps" :value="$anggota->no_tps" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="Contoh: 003"
                 hint="Kosongkan untuk mengikuti TPS dari Master Wilayah."
                 x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 3)" />
    </div>
    <x-field type="tel" label="Nomor HP / WhatsApp" name="no_hp" :value="$anggota->no_hp" inputmode="numeric" maxlength="13" autocomplete="off"
             hint="Format 08xxxxxxxxxx. Dipakai untuk kirim akun via WhatsApp." x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 13)" />
    @php $bankDipilih = old('bank_ewallet', $anggota->bank_ewallet); @endphp
    <div class="space-y-4 rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200"
         x-data="{ bank: @js($bankDipilih ?? ''), ewallet: @js(App\Support\BankEwallet::EWALLET) }">
        <x-select label="Bank / E-Wallet (opsional)" name="bank_ewallet" x-model="bank">
            <option value="">— Pilih bank atau e-wallet —</option>
            @foreach (App\Support\BankEwallet::BANK as $kelompok => $daftar)
                <optgroup label="{{ $kelompok }}">
                    @foreach ($daftar as $opsi)
                        <option value="{{ $opsi }}" @selected($bankDipilih === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </optgroup>
            @endforeach
            <optgroup label="E-Wallet">
                @foreach (App\Support\BankEwallet::EWALLET as $opsi)
                    <option value="{{ $opsi }}" @selected($bankDipilih === $opsi)>{{ $opsi }}</option>
                @endforeach
            </optgroup>
        </x-select>
        <div>
            <label for="no_rekening" class="mb-1.5 block text-sm font-semibold text-gray-700"
                   x-text="ewallet.includes(bank) ? 'Nomor ' + bank + ' (nomor HP terdaftar)' : (bank ? 'Nomor rekening ' + bank : 'Nomor rekening / e-wallet')">Nomor rekening / e-wallet</label>
            <input type="text" id="no_rekening" name="no_rekening" value="{{ old('no_rekening', $anggota->no_rekening) }}" inputmode="numeric" maxlength="50" autocomplete="off"
                   :required="bank !== ''" aria-describedby="no_rekening-hint{{ $errors->has('no_rekening') ? ' no_rekening-error' : '' }}" @error('no_rekening') aria-invalid="true" @enderror
                   x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 50)"
                   @class(['block min-h-12 w-full rounded-xl border-gray-300 text-base shadow-sm focus:border-red-500 focus:ring-red-500', 'border-red-400' => $errors->has('no_rekening')])>
            <p id="no_rekening-hint" class="mt-1 text-xs text-gray-500"
               x-text="bank === '' ? 'Pilih bank atau e-wallet dulu. Boleh dikosongkan jika belum ada.' : (ewallet.includes(bank) ? 'Isi nomor HP yang terdaftar di ' + bank + ', hanya angka.' : 'Hanya angka, tanpa spasi atau tanda strip.')">Pilih bank atau e-wallet dulu. Boleh dikosongkan jika belum ada.</p>
            @error('no_rekening')<p id="no_rekening-error" class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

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
