<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'image' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp'],
            'is_available' => ['required', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'in:' . implode(',', array_keys(Product::AVAILABLE_TAGS))],
            'options' => ['nullable', 'array'],
            'options.*.group_name' => ['nullable', 'string', 'max:100'],
            'options.*.name' => ['nullable', 'string', 'max:100'],
            'options.*.extra_price' => ['nullable', 'numeric', 'min:0', 'max:99999'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori seçmelisiniz.',
            'category_id.integer' => 'Geçerli bir kategori seçiniz.',
            'category_id.exists' => 'Seçilen kategori bulunamadı.',
            'name.required' => 'Ürün adı zorunludur.',
            'name.string' => 'Ürün adı metin olmalıdır.',
            'name.max' => 'Ürün adı en fazla 255 karakter olabilir.',
            'description.string' => 'Açıklama metin olmalıdır.',
            'description.max' => 'Açıklama en fazla 500 karakter olabilir.',
            'price.required' => 'Fiyat zorunludur.',
            'price.numeric' => 'Fiyat sayısal olmalıdır.',
            'price.min' => 'Fiyat sıfırdan küçük olamaz.',
            'price.max' => 'Fiyat en fazla 999999.99 TL olabilir.',
            'price.decimal' => 'Fiyat en fazla iki ondalık basamak içerebilir.',
            'image.image' => 'Geçerli bir fotoğraf yükleyiniz.',
            'image.mimes' => 'Fotoğraf JPG, PNG veya WebP biçiminde olmalıdır.',
            'image.uploaded' => 'Fotoğraf yüklenemedi. Dosya boyutunu kontrol ediniz.',
            'is_available.required' => 'Stok durumu zorunludur.',
            'is_available.boolean' => 'Stok durumu geçersiz.',
            'remove_image.boolean' => 'Fotoğraf kaldırma seçimi geçersiz.',
        ];
    }
}
