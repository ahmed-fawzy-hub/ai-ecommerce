<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $category = Category::where('slug', 'electronics')->first();
        if (!$category) {
            return;
        }
            
            Product::create([
                'category_id' => $category->id,
                'name' => 'Samsung Galaxy S21',
                'slug' => 'samsung-galaxy-s21',
                'description' => 'Samsung Galaxy S21 is a smartphone developed by Samsung Electronics. It was announced on January 14, 2021, and released on January 29, 2021.',
                'short_description' => 'Samsung Galaxy S21 is a smartphone developed by Samsung Electronics.',
                'price' => 799.99,
                'sale_price' => 699.99,
                'sku' => 'SGS21',
                'stock' => 10,
                'featured' => true,
                'status' => true,
                'views' => 100,
                'sales_count' => 10,
                'meta_title' => 'Samsung Galaxy S21',
                'meta_description' => 'Samsung Galaxy S21 is a smartphone developed by Samsung Electronics.',
                'meta_keywords' => 'Samsung, Galaxy, S21',
            ]);
            Product::create([
                'category_id' => $category->id,
                'name' => 'iPhone 12',
                'slug' => 'iphone-12',
                'description' => 'iPhone 12 is a smartphone developed by Apple Inc. It was announced on October 13, 2020, and released on October 23, 2020.',
                'short_description' => 'iPhone 12 is a smartphone developed by Apple Inc.',
                'price' => 799.99,
                'sale_price' => 699.99,
                'sku' => 'IP12',
                'stock' => 10,
                'featured' => true,
                'status' => true,
                'views' => 100,
                'sales_count' => 10,
                'meta_title' => 'iPhone 12',
                'meta_description' => 'iPhone 12 is a smartphone developed by Apple Inc.',
                'meta_keywords' => 'iPhone, Apple, 12',
            ]);
            
        
    }
}
