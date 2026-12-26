<?php

namespace App\Http\Requests\Wilayah;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage wilayah');
    }

    public function rules(): array
    {
        return [
            'desa_id' => ['required', 'integer', 'exists:desas,id'],
            'no_tps' => ['nullable', 'string', 'regex:/^[0-9]{1,3}$/'],
            'nama' => [
                'required', 'string', 'max:100',
                Rule::unique('rts', 'nama')
                    ->where('desa_id', $this->integer('desa_id'))
                    ->ignore($this->route('rt')),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['desa_id' => 'desa', 'nama' => 'nama RT/RW', 'no_tps' => 'TPS'];
    }
}
