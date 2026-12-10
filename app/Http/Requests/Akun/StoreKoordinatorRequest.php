<?php

namespace App\Http\Requests\Akun;

use App\Enums\Role;
use App\Models\Rt;
use App\Models\User;
use App\Services\WilayahScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreKoordinatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'no_hp' => preg_replace('/[\s\-]+/', '', (string) $this->input('no_hp')),
        ]);
    }

    public function rules(): array
    {
        $roles = array_map(fn (Role $r) => $r->value, $this->user()->roleEnum()?->creatableRoles() ?? []);

        return [
            'name' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'no_hp' => ['required', 'regex:/^08\d{8,11}$/', Rule::unique('users', 'username')],
            'role' => ['required', Rule::in($roles)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'kecamatan_id' => ['nullable', 'required_if:role,'.Role::Korcam->value, 'integer', 'exists:kecamatans,id'],
            'desa_id' => ['nullable', 'required_if:role,'.Role::Kordes->value, 'integer', 'exists:desas,id'],
            'rt_id' => ['nullable', 'required_if:role,'.Role::Korte->value, 'integer', 'exists:rts,id'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->any()) {
                    return;
                }

                $scope = app(WilayahScope::class);
                $actor = $this->user();

                [$field, $allowed] = match (Role::from($this->input('role'))) {
                    Role::Korcam => ['kecamatan_id', $scope->allowsKecamatan($actor, $this->integer('kecamatan_id'))],
                    Role::Kordes => ['desa_id', $scope->allowsDesa($actor, $this->integer('desa_id'))],
                    Role::Korte => ['rt_id', $scope->allowsRt($actor, Rt::findOrFail($this->integer('rt_id')))],
                    default => [null, true],
                };

                if (! $allowed) {
                    $validator->errors()->add($field, 'Wilayah yang dipilih di luar cakupan Anda.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'tanggal_lahir' => 'tanggal lahir',
            'no_hp' => 'nomor HP',
            'role' => 'jabatan',
            'foto' => 'foto koordinator',
            'foto_ktp' => 'foto KTP',
            'kecamatan_id' => 'kecamatan',
            'desa_id' => 'desa',
            'rt_id' => 'RT/TPS',
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-13 digit angka.',
            'no_hp.unique' => 'Nomor HP sudah terdaftar sebagai akun lain.',
            'kecamatan_id.required_if' => 'Kecamatan wajib dipilih.',
            'desa_id.required_if' => 'Desa wajib dipilih.',
            'rt_id.required_if' => 'RT/TPS wajib dipilih.',
        ];
    }
}
