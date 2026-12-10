<x-app-layout title="Registrasi Anggota">
    <x-page-header title="Registrasi Anggota Koncone Dede Pemalang" subtitle="Akun login anggota dibuat otomatis." :back="route('anggota.index')" />

    <div class="max-w-2xl">
        <x-card>
            <form method="POST" action="{{ route('anggota.store') }}" enctype="multipart/form-data" x-data="{ loading: false }" @submit="loading = true">
                @csrf
                @include('anggota._form')
                <div class="mt-6">
                    <x-submit-button>Simpan Anggota</x-submit-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
