<?php

namespace App\Http\Requests\Anggota;

use App\Enums\Role;
use App\Models\Rt;
use App\Rules\UniqueNik;
use App\Services\WilayahScope;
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
            'alamat' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'regex:/^08\d{8,11}$/'],
            'no_rekening' => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'rt_id' => ['required', 'integer', 'exists:rts,id'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('rt_id')) {
                    return;
                }

                $rt = Rt::find($this->integer('rt_id'));

                if (! $rt || ! app(WilayahScope::class)->allowsRt($this->user(), $rt)) {
                    $validator->errors()->add('rt_id', 'RT/TPS yang dipilih di luar wilayah Anda.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'nama' => 'nama',
            'alamat' => 'alamat',
            'no_hp' => 'nomor HP',
            'no_rekening' => 'nomor rekening',
            'rt_id' => 'RT/TPS',
            'foto' => 'foto anggota',
        ];
    }

    public function messages(): array
    {
        return [
            'nik.regex' => 'NIK harus 16 digit angka.',
            'nik.unique' => 'NIK sudah dipakai sebagai username akun lain.',
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-13 digit angka.',
            'no_rekening.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'foto.image' => 'File harus berupa foto.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
