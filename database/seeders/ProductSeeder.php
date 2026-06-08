<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Product::upsert([
            [
                'sku' => 'LAPTOP001',
                'name' => 'MacBook Pro',
                'price' => 150000,
                'inventory_quantity' => 20
            ],
            [
                'sku' => 'PHONE001',
                'name' => 'iPhone 16',
                'price' => 90000,
                'inventory_quantity' => 50
            ],
            [
                'sku' => 'MOUSE001',
                'name' => 'Wireless Mouse',
                'price' => 1500,
                'inventory_quantity' => 200
            ],
            [
                'sku' => 'KEYBOARD001',
                'name' => 'Mechanical Keyboard',
                'price' => 2000,
                'inventory_quantity' => 100
            ],
            [
                'sku' => 'HEADPHONE001',
                'name' => 'Sony Headphones',
                'price' => 8000,
                'inventory_quantity' => 75
            ]
        ], ['sku'], ['name', 'price', 'inventory_quantity']);
    }
}
