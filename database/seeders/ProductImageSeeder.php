<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductImage;
class ProductImageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $product = Product::where('slug', 'samsung-galaxy-s21')->first();
        if (!$product) {
            return;
        }
        ProductImage::create([
            'product_id' => $product->id,
            'image' => 'samsung-galaxy-s21.jpg',
            'position' => 1,
            'alt_text' => 'Samsung Galaxy S21',
            'status' => true,
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'image' => 'samsung-galaxy-s21-1.jpg',
            'position' => 2,
            'alt_text' => 'Samsung Galaxy S21',
            'status' => true,
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'image' => 'samsung-galaxy-s21-2.jpg',
            'position' => 3,
            'alt_text' => 'Samsung Galaxy S21',
            'status' => true,
        ]);
        $product = Product::where('slug', 'iphone-12')->first();
        if (!$product) {
            return;
        }
        ProductImage::create([
            'product_id' => $product->id,
            'image' => 'iphone-12.jpg',
            'position' => 1,
            'alt_text' => 'iPhone 12',
            'status' => true,
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'image' => 'iphone-12-1.jpg',
            'position' => 2,
            'alt_text' => 'iPhone 12',
            'status' => true,
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'image' => 'iphone-12-2.jpg',
            'position' => 3,
            'alt_text' => 'iPhone 12',
            'status' => true,
        ]);
    }
}
