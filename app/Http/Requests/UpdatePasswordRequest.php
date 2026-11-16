<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => [
                'bail',
                'required',
                'string',
                'min:8',
                'max:72',
                'confirmed',
                'different:current_password',
                function ($attribute, $value, $fail) {
                    if (strlen($value) > 72) {
                        $fail('Şifre çok uzun. Daha kısa bir şifre giriniz.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Mevcut şifrenizi giriniz.',
            'current_password.string' => 'Mevcut şifre metin olmalıdır.',
            'current_password.current_password' => 'Mevcut şifreniz hatalı.',
            'password.required' => 'Yeni şifrenizi giriniz.',
            'password.string' => 'Yeni şifre metin olmalıdır.',
            'password.min' => 'Yeni şifre en az 8 karakter olmalıdır.',
            'password.max' => 'Şifre çok uzun. Daha kısa bir şifre giriniz.',
            'password.confirmed' => 'Yeni şifre ve tekrarı eşleşmiyor.',
            'password.different' => 'Yeni şifre mevcut şifrenizden farklı olmalıdır.',
        ];
    }
}
