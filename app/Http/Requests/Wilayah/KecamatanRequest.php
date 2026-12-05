<?php

namespace App\Http\Requests\Wilayah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KecamatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage wilayah');
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('kecamatans', 'nama')->ignore($this->route('kecamatan'))],
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama kecamatan'];
    }
}
