<?php

namespace App\Http\Requests\Wilayah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage wilayah');
    }

    public function rules(): array
    {
        return [
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'nama' => [
                'required', 'string', 'max:100',
                Rule::unique('desas', 'nama')
                    ->where('kecamatan_id', $this->integer('kecamatan_id'))
                    ->ignore($this->route('desa')),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['kecamatan_id' => 'kecamatan', 'nama' => 'nama desa'];
    }
}
