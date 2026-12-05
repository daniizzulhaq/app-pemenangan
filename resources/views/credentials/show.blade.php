<x-app-layout title="Informasi Akun">
    <div class="mx-auto max-w-md">
        <div class="mb-5 flex flex-col items-center text-center">
            <span class="grid h-16 w-16 place-items-center rounded-full bg-green-100 text-green-600">
                <x-icon name="check" class="h-8 w-8" />
            </span>
            <h1 class="mt-3 text-xl font-bold text-gray-900">{{ $c['judul'] }}</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $c['nama'] }}</p>
        </div>

        <x-card>
            <div class="mb-4 flex gap-2 rounded-xl bg-amber-50 px-3 py-2.5 text-sm text-amber-800 ring-1 ring-amber-200">
                <x-icon name="warning" class="mt-0.5 h-5 w-5 shrink-0" />
                <p><strong>Password hanya ditampilkan sekali.</strong> Kirim atau catat sekarang sebelum meninggalkan halaman ini.</p>
            </div>

            <dl class="space-y-3">
                @foreach (['Username' => $c['username'], 'Password' => $c['password']] as $label => $value)
                    <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 px-4 py-3" x-data="copyText(@js($value))">
                        <div class="min-w-0">
                            <dt class="text-xs font-semibold uppercase text-gray-500">{{ $label }}</dt>
                            <dd class="truncate font-mono text-xl font-bold tracking-wide text-gray-900">{{ $value }}</dd>
                        </div>
                        <button type="button" @click="copy()" class="inline-flex min-h-10 shrink-0 items-center gap-1 rounded-lg px-3 text-sm font-semibold text-gray-600 ring-1 ring-gray-300 hover:bg-white">
                            <x-icon name="copy" class="h-4 w-4" /><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>
                @endforeach
            </dl>

            <a href="{{ $c['wa_link'] }}" target="_blank" rel="noopener"
               class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#25D366] px-5 text-base font-semibold text-white shadow-sm hover:brightness-95">
                <x-icon name="whatsapp" class="h-6 w-6" /> Kirim via WhatsApp
            </a>
            @unless ($c['no_hp'])
                <p class="mt-2 text-center text-xs text-gray-500">Nomor HP belum diisi — pilih kontak tujuan di WhatsApp.</p>
            @endunless
        </x-card>

        <div class="mt-4 grid gap-2">
            @isset($c['lanjut_url'])
                <a href="{{ $c['lanjut_url'] }}" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-red-600 px-5 font-semibold text-white hover:bg-red-700">
                    <x-icon name="plus" class="h-5 w-5" /> {{ $c['lanjut_label'] }}
                </a>
            @endisset
            <a href="{{ $c['kembali_url'] }}" class="inline-flex min-h-12 items-center justify-center rounded-xl px-5 font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-white">{{ $c['kembali_label'] }}</a>
        </div>
    </div>
</x-app-layout>
