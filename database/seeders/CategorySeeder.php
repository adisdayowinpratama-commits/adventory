<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Elektronik', 'description' => 'Produk elektronik'],
            ['name' => 'Aksesoris', 'description' => 'Aksesoris komputer'],
            ['name' => 'Peralatan Kantor', 'description' => 'Perlengkapan kantor'],
            ['name' => 'Furniture', 'description' => 'Perabot dan furniture'],
            ['name' => 'Peralatan Jaringan', 'description' => 'Perangkat jaringan komputer'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']]
            );
        }
    }
}