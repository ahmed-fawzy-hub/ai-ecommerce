<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeAndCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function product(Category $category, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Product ' . uniqid(),
            'slug' => 'product-' . uniqid(),
            'price' => 100,
            'sku' => 'SKU-' . uniqid(),
            'stock' => 5,
            'status' => true,
        ], $overrides));
    }

    /** @return array{0: Category, 1: Category, 2: Category} parent, child, grandchild */
    protected function categoryTree(): array
    {
        $parent = Category::create(['name' => 'Electronics', 'slug' => 'electronics', 'status' => true, 'position' => 1]);
        $child = Category::create(['name' => 'Mobile Phones', 'slug' => 'mobile-phones', 'parent_id' => $parent->id, 'level' => 2, 'status' => true]);
        $grandchild = Category::create(['name' => 'Android Phones', 'slug' => 'android-phones', 'parent_id' => $child->id, 'level' => 3, 'status' => true]);

        return [$parent, $child, $grandchild];
    }

    public function test_home_page_shows_banners_categories_and_product_sections(): void
    {
        [$parent] = $this->categoryTree();
        Category::create(['name' => 'Hidden Category', 'slug' => 'hidden', 'status' => false]);
        Banner::create(['title' => 'Winter Sale', 'image' => 'banners/winter.jpg', 'type' => 'slider', 'status' => true]);
        Banner::create(['title' => 'Old Banner', 'image' => 'banners/old.jpg', 'type' => 'slider', 'status' => false]);

        $this->product($parent, ['name' => 'Featured Laptop', 'featured' => true]);
        $this->product($parent, ['name' => 'Top Seller Phone', 'sales_count' => 50]);
        $this->product($parent, ['name' => 'Inactive Thing', 'status' => false]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Winter Sale')
            ->assertDontSee('Old Banner')
            ->assertSee('Shop by Category')
            ->assertSee(route('category.listing', 'electronics'), false)
            ->assertDontSee('Hidden Category')
            ->assertSee('Featured Products')
            ->assertSee('Featured Laptop')
            ->assertSee('Best Sellers')
            ->assertSee('Top Seller Phone')
            ->assertDontSee('Inactive Thing');
    }

    public function test_home_page_works_with_empty_database(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Shop Smarter')
            ->assertSee('No products available yet');
    }

    public function test_category_page_includes_products_of_all_subcategories(): void
    {
        [$parent, $child, $grandchild] = $this->categoryTree();
        $other = Category::create(['name' => 'Books', 'slug' => 'books', 'status' => true]);

        $this->product($parent, ['name' => 'Parent Gadget']);
        $this->product($grandchild, ['name' => 'Galaxy Android']);
        $this->product($other, ['name' => 'Novel Book']);

        $this->get(route('category.listing', 'electronics'))
            ->assertOk()
            ->assertSee('Parent Gadget')
            ->assertSee('Galaxy Android')
            ->assertDontSee('Novel Book')
            ->assertSee('Mobile Phones'); // subcategory link

        $this->get(route('category.listing', 'mobile-phones'))
            ->assertOk()
            ->assertSee('Galaxy Android')
            ->assertDontSee('Parent Gadget')
            ->assertSeeInOrder(['Home', 'Shop', 'Electronics', 'Mobile Phones']); // breadcrumbs
    }

    public function test_inactive_or_missing_category_returns_404(): void
    {
        Category::create(['name' => 'Hidden', 'slug' => 'hidden', 'status' => false]);

        $this->get(route('category.listing', 'hidden'))->assertNotFound();
        $this->get(route('category.listing', 'nope'))->assertNotFound();
    }

    public function test_listing_filters_by_brand_price_and_search_and_sorts_by_price(): void
    {
        [$parent] = $this->categoryTree();
        $apple = Brand::create(['name' => 'Apple', 'slug' => 'apple', 'status' => true]);
        $samsung = Brand::create(['name' => 'Samsung', 'slug' => 'samsung', 'status' => true]);

        $this->product($parent, ['name' => 'Cheap Phone', 'brand_id' => $samsung->id, 'price' => 50]);
        $this->product($parent, ['name' => 'Discount Phone', 'brand_id' => $apple->id, 'price' => 500, 'sale_price' => 90]);
        $this->product($parent, ['name' => 'Expensive Phone', 'brand_id' => $apple->id, 'price' => 900]);

        $url = route('category.listing', 'electronics');

        $this->get($url . '?brand[]=' . $apple->id)
            ->assertOk()
            ->assertSee('Discount Phone')
            ->assertSee('Expensive Phone')
            ->assertDontSee('Cheap Phone')
            ->assertSee('Samsung'); // other brands stay selectable

        // Price filter uses the sale price when there is a real discount.
        $this->get($url . '?min_price=60&max_price=100')
            ->assertOk()
            ->assertSee('Discount Phone')
            ->assertDontSee('Cheap Phone')
            ->assertDontSee('Expensive Phone');

        $this->get($url . '?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Cheap Phone', 'Discount Phone', 'Expensive Phone']);

        $this->get($url . '?sort=price_desc')
            ->assertOk()
            ->assertSeeInOrder(['Expensive Phone', 'Discount Phone', 'Cheap Phone']);

        $this->get(route('shop', ['q' => 'expensive']))
            ->assertOk()
            ->assertSee('Expensive Phone')
            ->assertDontSee('Cheap Phone');
    }

    public function test_listing_paginates_and_shows_empty_state(): void
    {
        [$parent, $child] = $this->categoryTree();

        foreach (range(1, 14) as $i) {
            $this->product($parent, ['name' => sprintf('Item %02d', $i)]);
        }

        $this->get(route('category.listing', 'electronics'))
            ->assertOk()
            ->assertSee('Showing 1–12 of 14 products')
            ->assertSee('Item 14')
            ->assertDontSee('Item 02');

        $this->get(route('category.listing', 'electronics') . '?page=2')
            ->assertOk()
            ->assertSee('Item 01')
            ->assertSee('Item 02');

        $this->get(route('category.listing', 'mobile-phones'))
            ->assertOk()
            ->assertSee('No products found in this category yet');
    }

    public function test_header_has_shop_link_categories_menu_and_search(): void
    {
        $this->categoryTree();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee(route('shop'), false)
            ->assertSee(route('category.listing', 'electronics'), false)
            ->assertSee(route('category.listing', 'mobile-phones'), false)
            ->assertSee('name="q"', false);
    }
}
