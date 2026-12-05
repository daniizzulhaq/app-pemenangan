<?php

namespace App\Http\Requests\Wilayah;

use Illuminate\Foundation\Http\FormRequest;

class ImportWilayahRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage wilayah');
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'file Excel'];
    }
}
