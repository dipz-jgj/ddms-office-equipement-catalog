<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Furniture', 'slug' => 'furniture'],
            ['name' => 'Computers & IT', 'slug' => 'computers-it'],
            ['name' => 'Printers & Scanners', 'slug' => 'printers-scanners'],
            ['name' => 'Office Supplies', 'slug' => 'office-supplies'],
            ['name' => 'Electronics', 'slug' => 'electronics'],
        ] as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                ['name' => $category['name']],
            );
        }
    }
}
