<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.image' => 'Geçerli bir logo görseli yükleyiniz.',
            'logo.mimes' => 'Logo JPG, PNG veya WebP biçiminde olmalıdır.',
            'logo.uploaded' => 'Logo yüklenemedi. PHP dosya yükleme sınırını kontrol ediniz.',
            'banner.image' => 'Geçerli bir üst görsel yükleyiniz.',
            'banner.mimes' => 'Üst görsel JPG, PNG veya WebP biçiminde olmalıdır.',
            'banner.uploaded' => 'Üst görsel yüklenemedi. PHP dosya yükleme sınırını kontrol ediniz.',
            'remove_logo.boolean' => 'Logo kaldırma seçimi geçersiz.',
            'remove_banner.boolean' => 'Üst görsel kaldırma seçimi geçersiz.',
        ];
    }
}
