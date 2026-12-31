<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartManageTest extends TestCase
{
    use RefreshDatabase;

    protected function createProduct(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'electronics'], ['name' => 'Electronics', 'status' => true]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Wireless Headphones',
            'slug' => 'wireless-headphones-' . uniqid(),
            'price' => 100.00,
            'sku' => 'WH-' . uniqid(),
            'stock' => 5,
            'status' => true,
        ], $overrides));
    }

    public function test_guest_can_update_quantity_within_stock(): void
    {
        $product = $this->createProduct();
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        $this->postJson(route('cart.update'), ['item_key' => "{$product->id}_0", 'quantity' => 3])
            ->assertOk()
            ->assertJson(['status' => true, 'quantity' => 3, 'item_total' => 300, 'cart_count' => 3, 'cart_total' => 300]);

        $this->postJson(route('cart.update'), ['item_key' => "{$product->id}_0", 'quantity' => 6])
            ->assertStatus(422)
            ->assertJson(['status' => false, 'message' => 'Only 5 item(s) available in stock.']);

        $this->assertSame(3, session("cart.{$product->id}_0.quantity"));
    }

    public function test_guest_can_remove_item_and_clear_cart(): void
    {
        $first = $this->createProduct();
        $second = $this->createProduct(['price' => 50.00]);
        $this->postJson(route('cart.add'), ['product_id' => $first->id, 'quantity' => 1])->assertOk();
        $this->postJson(route('cart.add'), ['product_id' => $second->id, 'quantity' => 2])->assertOk();

        $this->deleteJson(route('cart.remove', "{$first->id}_0"))
            ->assertOk()
            ->assertJson(['cart_count' => 2, 'cart_total' => 100]);

        $this->deleteJson(route('cart.remove', 'missing_0'))->assertNotFound();

        $this->deleteJson(route('cart.clear'))->assertOk()->assertJson(['cart_count' => 0]);
        $this->assertEmpty(session('cart', []));
    }

    public function test_user_can_update_and_remove_only_own_items(): void
    {
        $product = $this->createProduct(['sale_price' => 80.00]);
        $user = User::factory()->create();
        $other = User::factory()->create();

        $own = CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);
        $foreign = CartItem::create(['user_id' => $other->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->postJson(route('cart.update'), ['item_key' => (string) $own->id, 'quantity' => 2])
            ->assertOk()
            ->assertJson(['item_total' => 160, 'cart_total' => 160]);

        $this->actingAs($user)
            ->postJson(route('cart.update'), ['item_key' => (string) $foreign->id, 'quantity' => 2])
            ->assertStatus(422);

        $this->actingAs($user)->deleteJson(route('cart.remove', $foreign->id))->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['id' => $foreign->id, 'quantity' => 1]);

        $this->actingAs($user)->deleteJson(route('cart.remove', $own->id))->assertOk()->assertJson(['cart_count' => 0]);
        $this->assertDatabaseMissing('cart_items', ['id' => $own->id]);
    }

    public function test_cart_page_renders_ajax_hooks(): void
    {
        $product = $this->createProduct();
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('data-item-key="' . $product->id . '_0"', false)
            ->assertSee('id="clear-cart-btn"', false)
            ->assertSee('js/frontend/partials/cart.js', false);
    }

    public function test_cart_shows_real_shipping_options_instead_of_placeholder(): void
    {
        $product = $this->createProduct(['price' => 40]);
        $this->postJson(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertDontSee('Calculate Shipping')
            ->assertDontSee('Postcode/Zip')
            ->assertSee('Shipping Options')
            ->assertSee('Standard Delivery')
            ->assertSee('Express Delivery')
            ->assertSee('Local Pickup')
            ->assertSee('$10.00')
            ->assertSee('Add <strong>$60.00</strong> more to get free standard delivery.', false)
            ->assertSee('data-free-threshold="100"', false);

        // $40 x 3 = $120: standard delivery becomes free.
        $this->postJson(route('cart.update'), ['item_key' => "{$product->id}_0", 'quantity' => 3])->assertOk();

        $this->get(route('cart.index'))
            ->assertSee('Your order qualifies for free standard delivery.')
            ->assertDontSee('more to get free standard delivery');
    }
}
