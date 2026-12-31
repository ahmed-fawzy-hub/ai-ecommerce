<?php

namespace Tests\Feature;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductFiltersTest extends TestCase
{
    use RefreshDatabase;

    protected Category $shirts;

    protected Brand $nike;

    protected Brand $puma;

    protected AttributeValue $cotton;

    protected AttributeValue $wool;

    protected AttributeValue $slim;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shirts = Category::create(['name' => 'Shirts', 'slug' => 'shirts', 'status' => true]);
        $this->nike = Brand::create(['name' => 'Nike', 'slug' => 'nike', 'status' => true]);
        $this->puma = Brand::create(['name' => 'Puma', 'slug' => 'puma', 'status' => true]);

        $material = Attribute::create(['name' => 'Material', 'slug' => 'material', 'status' => true]);
        $fit = Attribute::create(['name' => 'Fit', 'slug' => 'fit', 'status' => true]);
        $this->cotton = AttributeValue::create(['atribute_id' => $material->id, 'value' => 'Cotton']);
        $this->wool = AttributeValue::create(['atribute_id' => $material->id, 'value' => 'Merino Wool']);
        $this->slim = AttributeValue::create(['atribute_id' => $fit->id, 'value' => 'Slim']);

        // Red Nike cotton slim, sizes S/M | Blue Puma wool, size L | Red Puma cotton, size M (out of the variant list: inactive XL)
        $a = $this->product('Alpha Tee', $this->nike, 'Red', 20, ['S', 'M']);
        $a->attributeValues()->attach([$this->cotton->id, $this->slim->id]);
        $b = $this->product('Beta Tee', $this->puma, 'Blue', 40, ['L']);
        $b->attributeValues()->attach([$this->wool->id]);
        $c = $this->product('Gamma Tee', $this->puma, 'Red', 60, ['M']);
        $c->attributeValues()->attach([$this->cotton->id]);
        $c->variants()->create(['size' => 'XL', 'sku' => 'G-XL', 'price' => 60, 'stock' => 3, 'position' => 2, 'status' => false]);
    }

    protected function product(string $name, Brand $brand, string $color, float $price, array $sizes): Product
    {
        $product = Product::create([
            'category_id' => $this->shirts->id, 'brand_id' => $brand->id, 'name' => $name, 'slug' => \Illuminate\Support\Str::slug($name),
            'color' => $color, 'price' => $price, 'sku' => 'SKU-' . uniqid(), 'stock' => 5, 'status' => true,
        ]);

        foreach ($sizes as $i => $size) {
            $product->variants()->create(['size' => $size, 'sku' => $name . $size, 'price' => $price, 'stock' => 5, 'position' => $i, 'status' => true]);
        }

        return $product;
    }

    protected function listing(array $query = [])
    {
        return $this->get(route('category.listing', 'shirts') . ($query ? '?' . http_build_query($query) : ''));
    }

    public function test_sidebar_shows_sizes_colors_and_attributes_with_counts(): void
    {
        $html = $this->listing()->assertOk()
            ->assertSee('data-filter-box="size"', false)
            ->assertSee('data-filter-box="color"', false)
            ->assertSee('data-filter-box="material"', false)
            ->assertSee('data-filter-box="fit"', false)
            ->assertSeeInOrder(['>S<', '>M<', '>L<'], false) // clothing order, not alphabetical
            ->assertSee('Merino Wool')
            ->assertSee('value="merino-wool"', false)
            ->getContent();

        $this->assertStringNotContainsString('value="xl"', $html); // inactive variant
        $this->assertMatchesRegularExpression('/Red<\/span>\s*<span[^>]*>\(2\)/', $html);
        $this->assertMatchesRegularExpression('/Cotton<\/span>\s*<span[^>]*>\(2\)/', $html);
    }

    public function test_filters_by_size_color_brand_and_attributes_with_readable_urls(): void
    {
        $this->listing(['size' => 'm'])->assertSee('Alpha Tee')->assertSee('Gamma Tee')->assertDontSee('Beta Tee');
        // Only an inactive variant has XL: the value is not offered, so it is ignored instead of emptying the page.
        $this->listing(['size' => 'xl'])->assertSee('Beta Tee')->assertDontSee('data-remove-filter="size"', false);
        $this->listing(['color' => 'red'])->assertSee('Alpha Tee')->assertSee('Gamma Tee')->assertDontSee('Beta Tee');
        $this->listing(['brand' => 'puma'])->assertSee('Beta Tee')->assertSee('Gamma Tee')->assertDontSee('Alpha Tee');
        $this->listing(['brand' => 'nike,puma'])->assertSee('Alpha Tee')->assertSee('Beta Tee');
        $this->listing(['brand' => [$this->nike->id]])->assertSee('Alpha Tee')->assertDontSee('Beta Tee'); // old links with ids

        // Values of one attribute: OR. Different attributes: AND.
        $this->listing(['material' => 'cotton,merino-wool'])->assertSee('Alpha Tee')->assertSee('Beta Tee')->assertSee('Gamma Tee');
        $this->listing(['material' => 'cotton', 'fit' => 'slim'])->assertSee('Alpha Tee')->assertDontSee('Gamma Tee')->assertDontSee('Beta Tee');

        // Everything together with price.
        $this->listing(['color' => 'red', 'size' => 'm', 'brand' => 'puma', 'max_price' => 100])
            ->assertSee('Gamma Tee')->assertDontSee('Alpha Tee')
            ->assertSee('data-remove-filter="size"', false)
            ->assertSee('Size: M')
            ->assertSee('Price: $0 – $100.00');
    }

    public function test_unknown_filter_values_are_ignored_safely(): void
    {
        $this->listing(['color' => 'purple', 'material' => '<script>', 'nonsense' => 'x', 'size' => ['l', ['nested']], 'fit' => ['a' => ['b' => 'c']]])
            ->assertOk()
            ->assertSee('Beta Tee')        // size=l still applied
            ->assertDontSee('Alpha Tee')
            ->assertDontSee('data-remove-filter="material"', false); // the bogus value is not echoed as a filter
    }

    public function test_ajax_request_returns_listing_html_as_json(): void
    {
        $response = $this->getJson(route('category.listing', 'shirts') . '?color=blue', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonStructure(['html', 'title', 'url']);

        $this->assertStringContainsString('Beta Tee', $response->json('html'));
        $this->assertStringNotContainsString('Alpha Tee', $response->json('html'));
        $this->assertStringNotContainsString('<html', $response->json('html'));
        $this->assertStringContainsString('Shirts |', $response->json('title'));

        // Normal visit: full page with the script.
        $this->listing()->assertSee('<html', false)->assertSee('js/frontend/listing.js', false)->assertSee('id="listing-page"', false);
    }

    public function test_pagination_keeps_filters(): void
    {
        foreach (range(1, 13) as $i) {
            $this->product("Extra Tee {$i}", $this->nike, 'Green', 10 + $i, ['S']);
        }

        $this->listing(['color' => 'green'])
            ->assertSee('Showing 1–12 of 13 products')
            ->assertSee('color=green', false)
            ->assertSee('page=2', false);
    }
}
