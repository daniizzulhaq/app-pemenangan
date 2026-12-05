<x-app-layout title="Ubah Anggota">
    <x-page-header title="Ubah Anggota" :subtitle="$anggota->nama" :back="route('anggota.show', $anggota)" />

    <div class="max-w-2xl">
        <x-card>
            <form method="POST" action="{{ route('anggota.update', $anggota) }}" enctype="multipart/form-data" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                @method('PUT')
                @include('anggota._form')
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row">
                    <a href="{{ route('anggota.show', $anggota) }}" class="inline-flex min-h-12 items-center justify-center rounded-xl px-5 font-semibold text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50">Batal</a>
                    <x-submit-button>Simpan Perubahan</x-submit-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
