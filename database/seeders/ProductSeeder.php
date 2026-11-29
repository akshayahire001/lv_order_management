<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        Product::factory()->create([
            'name' => 'Wireless Mouse',
            'sku' => 'SKU-MOUSE-001',
            'price' => 25.99,
            'stock_quantity' => 50,
        ]);

        Product::factory()->create([
            'name' => 'Mechanical Keyboard',
            'sku' => 'SKU-KEYB-001',
            'price' => 89.50,
            'stock_quantity' => 20,
        ]);

        Product::factory()->create([
            'name' => 'USB-C Hub',
            'sku' => 'SKU-HUB-001',
            'price' => 45.00,
            'stock_quantity' => 1,
        ]);

        Product::factory()->inactive()->create([
            'name' => 'Legacy VGA Cable',
            'sku' => 'SKU-VGA-001',
            'price' => 5.00,
            'stock_quantity' => 10,
        ]);

        Product::factory()->count(20)->create();
        Product::factory()->count(3)->inactive()->create();
    }
}
