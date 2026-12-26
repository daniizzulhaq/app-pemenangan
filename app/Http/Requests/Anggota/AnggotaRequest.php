<?php

namespace App\Http\Requests\Anggota;

use App\Enums\Role;
use App\Models\Rt;
use App\Rules\UniqueNik;
use App\Services\WilayahScope;
use App\Support\BankEwallet;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Aturan bersama untuk tambah & ubah anggota.
 */
abstract class AnggotaRequest extends FormRequest
{
    abstract protected function ignoreAnggotaId(): ?int;

    abstract protected function ignoreUserId(): ?int;

    protected function prepareForValidation(): void
    {
        $rekening = $this->input('no_rekening');
        if (is_string($rekening)) {
            $rekening = preg_replace('/[\s\-]+/', '', $rekening);
            $rekening = $rekening === '' ? null : $rekening;
        }

        $this->merge([
            'nik' => preg_replace('/\s+/', '', (string) $this->input('nik')),
            'no_hp' => preg_replace('/[\s\-]+/', '', (string) $this->input('no_hp')) ?: null,
            'nama' => trim((string) $this->input('nama')),
            'alamat' => trim((string) $this->input('alamat')),
            'no_rekening' => $rekening,
            'bank_ewallet' => $this->filled('bank_ewallet') ? $this->input('bank_ewallet') : null,
        ]);

        // Korte tidak memilih wilayah: selalu RT miliknya.
        if ($this->user()->hasRoleEnum(Role::Korte)) {
            $this->merge(['rt_id' => $this->user()->rt_id]);
        }
    }

    public function rules(): array
    {
        return [
            'nik' => [
                'bail', 'required', 'regex:/^\d{16}$/',
                new UniqueNik($this->ignoreAnggotaId()),
                Rule::unique('users', 'username')->ignore($this->ignoreUserId()),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'alamat' => ['required', 'string', 'max:255'],
            'no_rt' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
            'no_rw' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
            'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
            'no_hp' => ['nullable', 'regex:/^08\d{8,11}$/'],
            'bank_ewallet' => ['nullable', 'required_with:no_rekening', Rule::in(BankEwallet::all())],
            'no_rekening' => ['nullable', 'required_with:bank_ewallet', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ] + match ($this->user()->roleEnum()) {
            Role::Korkab => [
                'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
                'desa_id' => ['exclude'],
                'rt_id' => ['exclude'],
            ],
            Role::Korcam => [
                'desa_id' => ['required', 'integer', 'exists:desas,id'],
                'rt_id' => ['exclude'],
            ],
            default => ['rt_id' => ['required', 'integer', 'exists:rts,id']],
        };
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $field = match ($this->user()->roleEnum()) {
                    Role::Korkab => 'kecamatan_id',
                    Role::Korcam => 'desa_id',
                    default => 'rt_id',
                };
                if ($validator->errors()->has($field)) {
                    return;
                }

                $scope = app(WilayahScope::class);
                if ($field === 'kecamatan_id') {
                    if (! $scope->allowsKecamatan($this->user(), $this->integer($field))) {
                        $validator->errors()->add($field, 'Kecamatan yang dipilih di luar wilayah Anda.');
                    }
                } elseif ($field === 'desa_id') {
                    if (! $scope->allowsDesa($this->user(), $this->integer($field))) {
                        $validator->errors()->add($field, 'Desa/kelurahan yang dipilih di luar wilayah Anda.');
                    }
                } else {
                    $rt = Rt::find($this->integer($field));
                    if (! $rt || ! $scope->allowsRt($this->user(), $rt)) {
                        $validator->errors()->add($field, 'RT/TPS yang dipilih di luar wilayah Anda.');
                    }
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'nama' => 'nama',
            'tanggal_lahir' => 'tanggal lahir',
            'alamat' => 'alamat',
            'no_rt' => 'RT',
            'no_rw' => 'RW',
            'no_tps' => 'TPS',
            'no_hp' => 'nomor HP',
            'no_rekening' => 'nomor rekening',
            'bank_ewallet' => 'bank / e-wallet',
            'kecamatan_id' => 'kecamatan',
            'desa_id' => 'desa/kelurahan',
            'rt_id' => 'RT/TPS',
            'foto' => 'foto anggota',
            'foto_ktp' => 'foto KTP',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.regex' => 'NIK harus 16 digit angka.',
            'nik.unique' => 'NIK sudah dipakai sebagai username akun lain.',
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-13 digit angka.',
            'no_rekening.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'no_rekening.required_with' => 'Nomor rekening / e-wallet wajib diisi jika bank atau e-wallet dipilih.',
            'bank_ewallet.required_with' => 'Pilih bank atau e-wallet untuk nomor rekening ini.',
            'bank_ewallet.in' => 'Pilihan bank / e-wallet tidak valid.',
            'no_rt.regex' => 'RT harus berisi 1-3 digit angka.',
            'no_rw.regex' => 'RW harus berisi 1-3 digit angka.',
            'no_tps.regex' => 'TPS harus berisi 1-3 digit angka.',
            'foto.image' => 'File harus berupa foto.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto_ktp.image' => 'File KTP harus berupa foto.',
            'foto_ktp.mimes' => 'Foto KTP harus berformat JPG, PNG, atau WebP.',
            'foto_ktp.max' => 'Ukuran foto KTP maksimal 2 MB.',
        ];
    }
}
