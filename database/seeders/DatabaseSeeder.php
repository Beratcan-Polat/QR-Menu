<?php

namespace Database\Seeders;

use App\Models\Category;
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
    }
}