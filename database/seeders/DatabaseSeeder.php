<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('12345678'),
            ]
        );

        $categories = [
            [
                'name' => 'Sıcak İçecekler',
                'slug' => 'sicak-icecekler',
                'products' => [
                    ['name' => 'Türk Kahvesi', 'price' => '90.00'],
                    ['name' => 'Filtre Kahve', 'price' => '110.00'],
                    ['name' => 'Çay', 'price' => '40.00'],
                ],
            ],
            [
                'name' => 'Soğuk İçecekler',
                'slug' => 'soguk-icecekler',
                'products' => [
                    ['name' => 'Ice Latte', 'price' => '140.00'],
                    ['name' => 'Limonata', 'price' => '100.00'],
                    ['name' => 'Soğuk Çay', 'price' => '85.00'],
                ],
            ],
            [
                'name' => 'Yemekler',
                'slug' => 'yemekler',
                'products' => [
                    ['name' => 'Cheeseburger', 'price' => '280.00'],
                    ['name' => 'Tavuklu Sandviç', 'price' => '220.00'],
                    ['name' => 'Makarna', 'price' => '250.00'],
                ],
            ],
            [
                'name' => 'Tatlılar',
                'slug' => 'tatlilar',
                'products' => [
                    ['name' => 'Cheesecake', 'price' => '180.00'],
                    ['name' => 'Brownie', 'price' => '160.00'],
                    [
                        'name' => 'Tiramisu',
                        'price' => '175.00',
                        'is_available' => false,
                    ],
                ],
            ],
        ];

        foreach ($categories as $index => $categoryData) {
            $category = Category::updateOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );

            foreach ($categoryData['products'] as $productData) {
                $category->products()->updateOrCreate(
                    ['name' => $productData['name']],
                    [
                        'description' => null,
                        'price' => $productData['price'],
                        'is_available' => $productData['is_available'] ?? true,
                    ]
                );
            }
        }

        $restaurant = Restaurant::firstOrCreate(
            ['name' => 'Örnek Restoran'],
            [
                'latitude' => 37.06810306276964, 
                'longitude' => 37.37233589978309,
                'geofence_radius_meters' => 75,
            ]
        );

        for ($i = 1; $i <= 5; $i++) {
            RestaurantTable::firstOrCreate(
                [
                    'restaurant_id' => $restaurant->id,
                    'table_number' => 'Masa ' . $i,
                ],
                [
                    'is_active' => true,
                ]
            );
        }

        $productOptions = [
            'Türk Kahvesi' => [
                ['group_name' => 'Şeker Seçimi', 'name' => 'Sade', 'extra_price' => 0],
                ['group_name' => 'Şeker Seçimi', 'name' => 'Orta', 'extra_price' => 0],
                ['group_name' => 'Şeker Seçimi', 'name' => 'Şekerli', 'extra_price' => 0],
            ],
            'Ice Latte' => [
                ['group_name' => 'Süt Seçimi', 'name' => 'Normal Süt', 'extra_price' => 0],
                ['group_name' => 'Süt Seçimi', 'name' => 'Laktozsuz Süt', 'extra_price' => 2000],
                ['group_name' => 'Süt Seçimi', 'name' => 'Yulaf Sütü', 'extra_price' => 2500],
            ],
            'Cheeseburger' => [
                ['group_name' => 'Ekstralar', 'name' => 'Ekstra Cheddar', 'extra_price' => 3500],
                ['group_name' => 'Ekstralar', 'name' => 'Jalapeno Biber', 'extra_price' => 1500],
                ['group_name' => 'Pişme Derecesi', 'name' => 'Orta', 'extra_price' => 0],
                ['group_name' => 'Pişme Derecesi', 'name' => 'İyi Pişmiş', 'extra_price' => 0],
            ],
        ];

        foreach ($productOptions as $productName => $options) {
            $product = Product::where('name', $productName)->first();

            if (! $product) {
                continue;
            }

            foreach ($options as $option) {
                $product->options()->updateOrCreate(
                    [
                        'group_name' => $option['group_name'],
                        'name' => $option['name'],
                    ],
                    [
                        'extra_price' => $option['extra_price'],
                    ]
                );
            }
        }
    }
}