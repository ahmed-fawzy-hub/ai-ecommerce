<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductVariant;

class ProductVariantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $products = Product::all();
        foreach ($products as $product) {
            ProductVariant::create([
                'product_id' => $product->id,
                'size' => 'S',
                'sku' => $product->sku . '-S',
                'price' => $product->price,
                'stock' => $product->stock,
                'position' => 1,
                'status' => 1,
            ]);
            ProductVariant::create([
                'product_id' => $product->id,
                'size' => 'M',
                'sku' => $product->sku . '-M',
                'price' => $product->price,
                'stock' => $product->stock,
                'position' => 2,
                'status' => 1,
            ]);
            ProductVariant::create([
                'product_id' => $product->id,
                'size' => 'L',
                'sku' => $product->sku . '-L',
                'price' => $product->price,
                'stock' => $product->stock,
                'position' => 3,
                'status' => 1,
            ]);
            ProductVariant::create([
                'product_id' => $product->id,
                'size' => 'XL',
                'sku' => $product->sku . '-XL',
                'price' => $product->price,
                'stock' => $product->stock,
                'position' => 4,
                'status' => 1,
            ]);
        }
    }
}
