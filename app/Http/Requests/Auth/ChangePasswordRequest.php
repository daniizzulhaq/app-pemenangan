<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required', 'confirmed', 'different:current_password',
                Password::min(6)->letters()->numbers(),
                'not_in:'.$this->user()->username,
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => 'password lama',
            'password' => 'password baru',
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password lama.',
            'password.not_in' => 'Password tidak boleh sama dengan username.',
        ];
    }
}
