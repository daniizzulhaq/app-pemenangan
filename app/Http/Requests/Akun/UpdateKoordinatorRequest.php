<?php

namespace App\Http\Requests\Akun;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKoordinatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('akun'));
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
        return [
            'name' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['bail', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'no_hp' => ['required', 'regex:/^08\d{8,11}$/', Rule::unique('users', 'username')->ignore($this->route('akun'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'no_hp' => 'nomor HP', 'foto' => 'foto koordinator', 'foto_ktp' => 'foto KTP', 'tanggal_lahir' => 'tanggal lahir'];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP harus diawali 08 dan berisi 10-13 digit angka.',
            'no_hp.unique' => 'Nomor HP sudah terdaftar sebagai akun lain.',
        ];
    }
}
