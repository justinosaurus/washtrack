<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Seed sample laundry categories.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Regular Laundry',
                'description' => 'Everyday shirts, pants, shorts, and casual wear.',
                'price_per_kg' => 45.00,
                'is_active' => true,
            ],
            [
                'name' => 'Delicate Clothes',
                'description' => 'Gentle wash and low-heat drying for delicate fabrics.',
                'price_per_kg' => 75.00,
                'is_active' => true,
            ],
            [
                'name' => 'Bedsheets and Linens',
                'description' => 'Bed sheets, pillowcases, towels, and table linens.',
                'price_per_kg' => 60.00,
                'is_active' => true,
            ],
            [
                'name' => 'Comforters and Blankets',
                'description' => 'Heavy blankets, duvets, and quilted comforters.',
                'price_per_kg' => 85.00,
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            Category::query()->updateOrCreate(
                ['name' => $category['name']],
                [
                    'description' => $category['description'],
                    'price_per_kg' => $category['price_per_kg'],
                    'is_active' => $category['is_active'],
                ]
            );
        }
    }
}
