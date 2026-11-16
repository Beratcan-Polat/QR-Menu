<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categories' => ['required', 'array', 'list', 'min:1'],
            'categories.*' => ['required', 'integer', 'distinct', 'exists:categories,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'categories.required' => 'Kategori sırası gönderilmedi.',
            'categories.array' => 'Kategori sırası geçersiz.',
            'categories.list' => 'Kategori sırası geçersiz.',
            'categories.min' => 'En az bir kategori gönderilmelidir.',
            'categories.*.required' => 'Kategori bilgisi eksik.',
            'categories.*.integer' => 'Kategori bilgisi geçersiz.',
            'categories.*.distinct' => 'Bir kategori birden fazla kez gönderilemez.',
            'categories.*.exists' => 'Kategori listesi değişmiş. Sayfayı yenileyiniz.',
        ];
    }
}
