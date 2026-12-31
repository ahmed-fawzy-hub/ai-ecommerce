<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Frontend\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AddToCartTest extends TestCase
{
    use RefreshDatabase;

    protected function createCategory(): Category
    {
        return Category::create([
            'name' => 'Electronics',
            'slug' => 'electronics',
            'status' => true,
        ]);
    }

    protected function createProduct(array $overrides = []): Product
    {
        $category = $overrides['category'] ?? $this->createCategory();
        unset($overrides['category']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Wireless Headphones',
            'slug' => 'wireless-headphones-' . uniqid(),
            'price' => 150.00,
            'sku' => 'WH-' . uniqid(),
            'stock' => 10,
            'status' => true,
        ], $overrides));
    }

    public function test_guest_can_add_product_without_variants_to_session_cart(): void
    {
        $product = $this->createProduct(['stock' => 5]);

        $response = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertOk()
            ->assertJson([
                'status' => true,
                'message' => 'Product added to cart successfully',
                'cart_count' => 2,
            ]);

        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame([
            "{$product->id}_0" => [
                'product_id' => $product->id,
                'variant_id' => null,
                'quantity' => 2,
            ],
        ], session('cart'));

        // Adding again increments quantity in session
        $secondResponse = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $secondResponse->assertOk()->assertJson(['cart_count' => 3]);
        $this->assertSame(3, session("cart.{$product->id}_0.quantity"));
    }

    public function test_guest_can_add_product_variant_to_session_cart(): void
    {
        $product = $this->createProduct(['stock' => 0]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'Large',
            'sku' => 'WH-LRG',
            'price' => 165.00,
            'stock' => 4,
            'position' => 1,
            'status' => true,
        ]);

        $response = $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]);

        $response->assertOk()->assertJson([
            'status' => true,
            'cart_count' => 2,
        ]);

        $this->assertSame([
            "{$product->id}_{$variant->id}" => [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ],
        ], session('cart'));
    }

    public function test_authenticated_user_stores_and_increments_cart_items_in_database(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['stock' => 6]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'Medium',
            'sku' => 'WH-MED',
            'price' => 155.00,
            'stock' => 6,
            'position' => 1,
            'status' => true,
        ]);

        $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 2,
            ])
            ->assertOk()
            ->assertJson([
                'status' => true,
                'cart_count' => 2,
            ]);

        $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $product->id,
                'variant_id' => $variant->id,
                'quantity' => 3,
            ])
            ->assertOk()
            ->assertJson([
                'status' => true,
                'cart_count' => 5,
            ]);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 5,
        ]);
        $this->assertSame(1, CartItem::count());
        $this->assertEmpty(session('cart', []));
    }

    public function test_it_rejects_requests_exceeding_available_stock(): void
    {
        $user = User::factory()->create();
        $product = $this->createProduct(['stock' => 3]);

        $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertStatus(422)
            ->assertJson([
                'status' => false,
                'message' => 'Only 3 item(s) available in stock.',
            ]);
    }

    public function test_it_requires_variant_when_product_has_active_variants_and_rejects_mismatched_variant(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct(['category' => $category]);
        $otherProduct = $this->createProduct(['category' => $category]);

        ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'S',
            'sku' => 'P1-S',
            'price' => 100.00,
            'stock' => 5,
            'position' => 1,
            'status' => true,
        ]);

        $otherVariant = ProductVariant::create([
            'product_id' => $otherProduct->id,
            'size' => 'XL',
            'sku' => 'P2-XL',
            'price' => 120.00,
            'stock' => 5,
            'position' => 1,
            'status' => true,
        ]);

        // Missing variant when product has variants
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJson([
                'status' => false,
                'message' => 'Please select a size/variant.',
            ]);

        // Variant belonging to another product
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'variant_id' => $otherVariant->id,
            'quantity' => 1,
        ])->assertStatus(422)
            ->assertJson([
                'status' => false,
                'message' => 'Selected product variant is invalid or unavailable.',
            ]);
    }

    public function test_product_detail_page_renders_add_to_cart_controls_and_variant_ids(): void
    {
        $product = $this->createProduct();
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => '128GB',
            'sku' => 'WH-128',
            'price' => 199.00,
            'stock' => 5,
            'position' => 1,
            'status' => true,
        ]);

        $response = $this->get(route('product.detail', $product->slug));

        $response->assertOk()
            ->assertSee('id="add-to-cart-form"', false)
            ->assertSee(route('cart.add'), false)
            ->assertSee("data-variant-id=\"{$variant->id}\"", false)
            ->assertSee('name="csrf-token"', false);
    }

    public function test_guest_session_cart_moves_to_database_on_login_and_merges_existing_quantities(): void
    {
        $user = User::create([
            'name' => 'Cart User',
            'email' => 'cartuser@example.com',
            'phone' => '01012345679',
            'password' => Hash::make('secret123'),
            'status' => 1,
        ]);

        $category = $this->createCategory();
        $product = $this->createProduct(['category' => $category, 'stock' => 4]);
        $otherProduct = $this->createProduct(['category' => $category, 'stock' => 5]);

        // Existing item in DB for this user
        CartItem::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => 2,
        ]);

        // Guest adds items to session (2 + 3 exceeds stock 4 -> capped at 4; otherProduct -> 2)
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ])->assertOk();

        $this->postJson(route('cart.add'), [
            'product_id' => $otherProduct->id,
            'quantity' => 2,
        ])->assertOk();

        $this->postJson(route('login.store'), [
            'email' => 'cartuser@example.com',
            'password' => 'secret123',
        ])->assertOk()->assertJson(['status' => true]);

        $this->assertAuthenticatedAs($user);
        $this->assertEmpty(session('cart', []));
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'product_variant_id' => null,
            'quantity' => 4,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $otherProduct->id,
            'product_variant_id' => null,
            'quantity' => 2,
        ]);
    }

    public function test_get_cart_items_and_total_work_for_guest_and_authenticated_user(): void
    {
        $cartService = app(CartService::class);
        $category = $this->createCategory();

        $discountedProduct = $this->createProduct([
            'category' => $category,
            'price' => 200.00,
            'sale_price' => 150.00,
            'stock' => 5,
        ]);

        $variantProduct = $this->createProduct([
            'category' => $category,
            'price' => 100.00,
            'stock' => 0,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $variantProduct->id,
            'size' => 'Large',
            'sku' => 'VP-LRG',
            'price' => 120.00,
            'stock' => 5,
            'position' => 1,
            'status' => true,
        ]);

        // Guest cart
        $this->postJson(route('cart.add'), [
            'product_id' => $discountedProduct->id,
            'quantity' => 2,
        ])->assertOk();

        $guestItems = $cartService->getCartItems();
        $this->assertCount(1, $guestItems);
        $this->assertSame($discountedProduct->id, $guestItems->first()['product_id']);
        $this->assertSame(2, $guestItems->first()['quantity']);
        $this->assertSame(300.0, $cartService->getCartTotal());

        // Authenticated user cart
        $user = User::factory()->create();
        $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $variantProduct->id,
                'variant_id' => $variant->id,
                'quantity' => 3,
            ])
            ->assertOk();

        $authItems = $cartService->getCartItems();
        $this->assertCount(1, $authItems);
        $this->assertInstanceOf(CartItem::class, $authItems->first());
        $this->assertSame($variantProduct->id, $authItems->first()->product->id);
        $this->assertSame($variant->id, $authItems->first()->variant->id);
        $this->assertSame(360.0, $cartService->getCartTotal());
    }

    public function test_cart_page_renders_empty_state_when_cart_is_empty(): void
    {
        $response = $this->get(route('cart.index'));

        $response->assertOk()
            ->assertSee('Cart')
            ->assertSee('There are no more items in your cart')
            ->assertSee(route('cart.index'), false);
    }

    public function test_cart_page_and_header_badge_display_guest_and_authenticated_items(): void
    {
        $category = $this->createCategory();
        $product = $this->createProduct([
            'category' => $category,
            'name' => 'Bluetooth Speaker',
            'price' => 100.00,
            'sale_price' => 80.00,
            'stock' => 10,
        ]);

        // Guest adds 2 items
        $this->postJson(route('cart.add'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertOk();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Bluetooth Speaker')
            ->assertSee('$80.00')
            ->assertSee('$160.00')
            ->assertSee(route('cart.index'), false);

        // Login page also receives shared cartCount = 2 in header badge
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeInOrder(['data-cart-count', '2'], false);

        // Authenticated user with variant item in DB
        $user = User::factory()->create();
        $variantProduct = $this->createProduct([
            'category' => $category,
            'name' => 'Mechanical Keyboard',
            'price' => 120.00,
            'stock' => 0,
        ]);
        $variant = ProductVariant::create([
            'product_id' => $variantProduct->id,
            'size' => 'TKL Blue',
            'sku' => 'MK-TKL',
            'price' => 140.00,
            'stock' => 5,
            'position' => 1,
            'status' => true,
        ]);

        $this->actingAs($user)
            ->postJson(route('cart.add'), [
                'product_id' => $variantProduct->id,
                'variant_id' => $variant->id,
                'quantity' => 3,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Mechanical Keyboard')
            ->assertSee('TKL Blue')
            ->assertSee('$140.00')
            ->assertSee('$420.00');
    }

    public function test_product_detail_page_renders_view_cart_link(): void
    {
        $product = $this->createProduct();

        $this->get(route('product.detail', $product->slug))
            ->assertOk()
            ->assertSee('id="view-cart-link"', false)
            ->assertSee(route('cart.index'), false);
    }
}
