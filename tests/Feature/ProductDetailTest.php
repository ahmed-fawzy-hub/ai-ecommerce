<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_displays_product_detail_page_with_color_variations_and_related_data(): void
    {
        $category = Category::create([
            'name' => 'Smartphones',
            'slug' => 'smartphones',
            'status' => true,
        ]);

        $brand = Brand::create([
            'name' => 'Apple',
            'slug' => 'apple',
            'status' => true,
        ]);

        $blackPhone = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'product_family' => 'IPHONE15',
            'color' => 'Black',
            'name' => 'iPhone 15 Black',
            'slug' => 'iphone-15-black',
            'short_description' => 'Flagship smartphone in sleek black.',
            'description' => 'Full details for iPhone 15 Black.',
            'price' => 999.00,
            'sale_price' => 899.00,
            'sku' => 'IP15-BLK',
            'stock' => 12,
            'image' => 'products/iphone-black.jpg',
            'status' => true,
            'views' => 5,
        ]);

        $bluePhone = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'product_family' => 'IPHONE15',
            'color' => 'Blue',
            'name' => 'iPhone 15 Blue',
            'slug' => 'iphone-15-blue',
            'price' => 999.00,
            'sku' => 'IP15-BLU',
            'stock' => 8,
            'image' => 'products/iphone-blue.jpg',
            'status' => true,
        ]);

        // Inactive color in the same family should not be displayed
        Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'product_family' => 'IPHONE15',
            'color' => 'Green',
            'name' => 'iPhone 15 Green',
            'slug' => 'iphone-15-green',
            'price' => 999.00,
            'sku' => 'IP15-GRN',
            'stock' => 4,
            'status' => false,
        ]);

        // Different product family in the same category should appear under related, not colors
        $otherPhone = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'product_family' => 'IPHONE14',
            'color' => 'White',
            'name' => 'iPhone 14 White',
            'slug' => 'iphone-14-white',
            'price' => 799.00,
            'sku' => 'IP14-WHT',
            'stock' => 6,
            'status' => true,
        ]);

        ProductImage::create([
            'product_id' => $blackPhone->id,
            'image' => 'products/iphone-black-side.jpg',
            'position' => 1,
            'alt_text' => 'Side view',
            'status' => true,
        ]);

        ProductVariant::create([
            'product_id' => $blackPhone->id,
            'size' => '256GB',
            'sku' => 'IP15-BLK-256',
            'price' => 1099.00,
            'stock' => 5,
            'position' => 1,
            'status' => true,
        ]);

        $attribute = Attribute::create([
            'name' => 'RAM',
            'slug' => 'ram',
            'status' => true,
        ]);

        $attributeValue = AttributeValue::create([
            'atribute_id' => $attribute->id,
            'value' => '8GB',
        ]);

        $blackPhone->attributeValues()->attach($attributeValue->id);

        $response = $this->get(route('product.detail', $blackPhone->slug));

        $response->assertOk();
        $response->assertViewIs('frontend.products.detail');
        $response->assertSee('iPhone 15 Black');
        $response->assertSee('Apple');
        $response->assertSee('Smartphones');
        $response->assertSee('899.00');
        $response->assertSee('256GB');
        $response->assertSee('RAM');
        $response->assertSee('8GB');

        // Color variations include active Black & Blue links, exclude inactive Green
        $response->assertSee(route('product.detail', $bluePhone->slug));
        $response->assertSee('Blue');
        $response->assertDontSee('iPhone 15 Green');

        // Related products section includes other family in same category
        $response->assertSee($otherPhone->name);

        // Product zoom markup and scripts
        $response->assertSee('data-zoom-image="' . asset('storage/products/iphone-black.jpg') . '"', false);
        $response->assertSee('data-zoom-image="' . asset('storage/products/iphone-black-side.jpg') . '"', false);
        $response->assertSee('js/frontend/jquery.elevatezoom.js');
        $response->assertSee('initProductZoom', false);

        // Views incremented by 1
        $this->assertSame(6, $blackPhone->fresh()->views);
    }

    public function test_it_returns_404_for_inactive_or_missing_product(): void
    {
        $category = Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'status' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Hidden Product',
            'slug' => 'hidden-product',
            'price' => 100.00,
            'sku' => 'HID-1',
            'stock' => 1,
            'status' => false,
        ]);

        $this->get(route('product.detail', 'hidden-product'))->assertNotFound();
        $this->get(route('product.detail', 'non-existent-slug'))->assertNotFound();
    }

    public function test_it_does_not_group_products_with_null_product_family_as_color_variations(): void
    {
        $category = Category::create([
            'name' => 'Accessories',
            'slug' => 'accessories',
            'status' => true,
        ]);

        $caseOne = Product::create([
            'category_id' => $category->id,
            'name' => 'Case One',
            'slug' => 'case-one',
            'product_family' => null,
            'color' => 'Red',
            'price' => 25.00,
            'sku' => 'CASE-1',
            'stock' => 10,
            'status' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Case Two',
            'slug' => 'case-two',
            'product_family' => null,
            'color' => 'Yellow',
            'price' => 30.00,
            'sku' => 'CASE-2',
            'stock' => 10,
            'status' => true,
        ]);

        $response = $this->get(route('product.detail', $caseOne->slug));

        $response->assertOk();
        $response->assertViewHas('colorVariations', fn ($variations) => $variations->isEmpty());
    }
}
