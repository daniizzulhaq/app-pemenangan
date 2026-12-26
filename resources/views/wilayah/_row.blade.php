{{--
    Baris master wilayah dengan ubah inline + hapus.
    Variabel: $nama, $info, $updateUrl, $deleteUrl, $deleteMessage, $hidden (array name => value), $link (opsional [label, url])
--}}
<div class="flex items-center gap-3 border-b border-gray-100 px-4 py-3 last:border-0 sm:px-5" x-data="{ edit: false }">
    <div class="min-w-0 flex-1" x-show="!edit">
        <div class="flex items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="font-semibold">{{ $nama }}</p>
                <p class="text-xs text-gray-500">{{ $info }}</p>
            </div>
            @if ($tpsField ?? false)
                <div class="w-20 shrink-0 text-sm">
                    <p class="text-xs font-semibold text-gray-500">TPS</p>
                    <p>{{ $tpsValue ?? 'Belum diisi' }}</p>
                </div>
            @endif
        </div>
    </div>
    <form x-show="edit" x-cloak method="POST" action="{{ $updateUrl }}" class="flex flex-1 flex-wrap gap-2">
        @csrf
        @method('PUT')
        @foreach ($hidden ?? [] as $hName => $hValue)
            <input type="hidden" name="{{ $hName }}" value="{{ $hValue }}">
        @endforeach
        <input name="nama" value="{{ $nama }}" required aria-label="Nama" class="min-h-10 min-w-0 flex-1 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
        @if ($tpsField ?? false)
            <input name="no_tps" value="{{ $tpsValue }}" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" placeholder="TPS" aria-label="TPS" class="min-h-10 w-24 rounded-lg border-gray-300 text-sm focus:border-red-500 focus:ring-red-500">
        @endif
        <button class="min-h-10 rounded-lg bg-red-600 px-3 text-sm font-semibold text-white">Simpan</button>
        <button type="button" @click="edit = false" class="min-h-10 rounded-lg px-3 text-sm text-gray-600 ring-1 ring-gray-300">Batal</button>
    </form>
    <div class="flex shrink-0 gap-1" x-show="!edit">
        @isset($link)
            <a href="{{ $link[1] }}" class="rounded-lg px-2 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-100">{{ $link[0] }}</a>
        @endisset
        <button type="button" @click="edit = true" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" title="Ubah"><x-icon name="pencil" class="h-5 w-5" /></button>
        <x-confirm-delete :action="$deleteUrl" :title="'Hapus '.$nama.'?'" :message="$deleteMessage">
            <button type="button" class="rounded-lg p-2 text-red-500 hover:bg-red-50" title="Hapus"><x-icon name="trash" class="h-5 w-5" /></button>
        </x-confirm-delete>
    </div>
</div>
