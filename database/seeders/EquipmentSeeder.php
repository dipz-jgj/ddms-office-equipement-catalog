<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;
use RuntimeException;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $categorySlugs = [
            'furniture',
            'computers-it',
            'printers-scanners',
            'office-supplies',
            'electronics',
        ];
        $categories = Category::query()
            ->whereIn('slug', $categorySlugs)
            ->get()
            ->keyBy('slug');

        foreach ($categorySlugs as $slug) {
            if (! $categories->has($slug)) {
                throw new RuntimeException("Required category [{$slug}] is missing. Run CategorySeeder first.");
            }
        }

        $equipments = [
            ['code' => 'EQ-001', 'name' => 'Ergonomic Office Chair', 'category' => 'furniture', 'status' => 'active'],
            ['code' => 'EQ-002', 'name' => 'Meja Kerja 120 cm', 'category' => 'furniture', 'status' => 'active'],
            ['code' => 'EQ-003', 'name' => 'Laptop Dell Latitude 5450', 'category' => 'computers-it', 'status' => 'active'],
            ['code' => 'EQ-004', 'name' => 'Desktop Lenovo ThinkCentre', 'category' => 'computers-it', 'status' => 'inactive'],
            ['code' => 'EQ-005', 'name' => 'Printer Laser Monochrome', 'category' => 'printers-scanners', 'status' => 'active'],
            ['code' => 'EQ-006', 'name' => 'Scanner Dokumen A4', 'category' => 'printers-scanners', 'status' => 'active'],
            ['code' => 'EQ-007', 'name' => 'Kertas A4 80 gsm', 'category' => 'office-supplies', 'status' => 'active'],
            ['code' => 'EQ-008', 'name' => 'Whiteboard Marker Set', 'category' => 'office-supplies', 'status' => 'inactive'],
            ['code' => 'EQ-009', 'name' => 'Proyektor Full HD', 'category' => 'electronics', 'status' => 'active'],
            ['code' => 'EQ-010', 'name' => 'UPS 1200 VA', 'category' => 'electronics', 'status' => 'active'],
        ];

        foreach ($equipments as $equipment) {
            Equipment::query()->firstOrCreate(
                ['code' => $equipment['code']],
                [
                    'name' => $equipment['name'],
                    'category_id' => $categories->get($equipment['category'])->id,
                    'status' => $equipment['status'],
                ],
            );
        }
    }
}