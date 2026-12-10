<x-app-layout title="Buat Akun">
    <x-page-header title="Buat Akun Koordinator" subtitle="Username = nomor HP. Password dibuat otomatis." :back="route('akun.index')" />

    @php
        $levels = collect($roles)->mapWithKeys(fn ($r) => [$r->value => $r->wilayahLevel()]);
        $defaultRole = old('role', count($roles) === 1 ? $roles[0]->value : '');
    @endphp

    <div class="max-w-2xl">
        <x-card>
            <form method="POST" action="{{ route('akun.store') }}" enctype="multipart/form-data" class="space-y-4" x-data="{ loading: false, role: @js($defaultRole), levels: @js($levels) }" @submit="loading = true">
                @csrf
                @if (count($roles) === 1)
                    <input type="hidden" name="role" value="{{ $roles[0]->value }}">
                    <div class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">
                        Jabatan: <strong>{{ $roles[0]->label() }}</strong>
                    </div>
                @else
                    <x-select name="role" label="Jabatan" required x-model="role">
                        <option value="">— Pilih jabatan —</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </x-select>
                @endif

                <x-field label="Nama lengkap" name="name" required autocapitalize="words" />
                <x-field type="date" label="Tanggal lahir (opsional)" name="tanggal_lahir" :max="now('Asia/Jakarta')->toDateString()" />
                <x-foto-akun nama="koordinator" />
                <x-foto-ktp />
                <x-field type="tel" label="Nomor HP / WhatsApp" name="no_hp" inputmode="numeric" maxlength="13" required
                         hint="Format 08xxxxxxxxxx. Menjadi username untuk login." x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 13)" />

                {{-- Pilihan wilayah mengikuti jabatan --}}
                @if (count($roles) === 1)
                    <x-wilayah-select :kecamatans="$kecamatans" :level="$roles[0]->wilayahLevel()" required />
                @else
                <template x-if="levels[role] === 'kecamatan'">
                    <div><x-wilayah-select :kecamatans="$kecamatans" level="kecamatan" required /></div>
                </template>
                <template x-if="levels[role] === 'desa'">
                    <div><x-wilayah-select :kecamatans="$kecamatans" level="desa" required /></div>
                </template>
                <template x-if="levels[role] === 'rt'">
                    <div><x-wilayah-select :kecamatans="$kecamatans" level="rt" required /></div>
                </template>
                @endif

                <div class="pt-2">
                    <x-submit-button>Buat Akun</x-submit-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
