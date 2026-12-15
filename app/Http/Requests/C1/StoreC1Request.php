<?php

namespace App\Http\Requests\C1;

use App\Enums\Role;
use App\Models\C1Upload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreC1Request extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', C1Upload::class);
    }

    public function rules(): array
    {
        return [
            'kecamatan_id' => ['bail', 'required', 'integer', Rule::exists('kecamatans', 'id')
                ->when($this->user()->hasRoleEnum(Role::Kordes), fn ($rule) => $rule->where('id', $this->user()->kecamatan_id))],
            'desa_id' => ['bail', 'required', 'integer', Rule::exists('desas', 'id')
                ->where('kecamatan_id', $this->integer('kecamatan_id'))
                ->when($this->user()->hasRoleEnum(Role::Kordes), fn ($rule) => $rule->where('id', $this->user()->desa_id))],
            'rt_id' => ['bail', 'required', 'integer', Rule::exists('rts', 'id')->where('desa_id', $this->integer('desa_id'))],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['kecamatan_id' => 'kecamatan', 'desa_id' => 'desa/kelurahan', 'rt_id' => 'RT/TPS', 'foto' => 'foto C1'];
    }

    public function messages(): array
    {
        return [
            'kecamatan_id.exists' => 'Kecamatan tidak valid atau di luar wilayah Anda.',
            'desa_id.exists' => 'Desa tidak sesuai kecamatan atau di luar wilayah Anda.',
            'rt_id.exists' => 'RT/TPS tidak termasuk desa yang dipilih.',
            'foto.required' => 'Pilih foto C1 terlebih dahulu.',
            'foto.image' => 'File C1 harus berupa foto.',
            'foto.mimes' => 'Foto C1 harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto C1 maksimal 2 MB.',
        ];
    }
}
