<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const AVAILABLE_TAGS = [
        'vegan' => ['label' => 'Vegan', 'badge' => 'text-bg-success'],
        'vejetaryen' => ['label' => 'Vejetaryen', 'badge' => 'text-bg-success'],
        'glutensiz' => ['label' => 'Glutensiz', 'badge' => 'text-bg-info'],
        'acili' => ['label' => 'Acılı', 'badge' => 'text-bg-danger'],
        'sut_icerir' => ['label' => 'Süt İçerir', 'badge' => 'text-bg-warning'],
        'findik_fistik' => ['label' => 'Fındık / Fıstık', 'badge' => 'text-bg-secondary'],
    ];

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'image',
        'is_available',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
            'tags' => 'array',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class);
    }

    public function priceInKurus(): int
    {
        return (int) round(((float) $this->price) * 100);
    }
}
