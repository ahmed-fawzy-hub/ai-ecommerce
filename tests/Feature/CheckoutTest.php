<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->user = User::factory()->create(['phone' => '0100000000']);
    }

    protected function product(array $overrides = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'general'], ['name' => 'General', 'status' => true]);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Item ' . uniqid(),
            'slug' => 'item-' . uniqid(),
            'price' => 40,
            'sku' => 'SKU-' . uniqid(),
            'stock' => 10,
            'status' => true,
        ], $overrides));
    }

    protected function cart(Product $product, int $quantity, ?ProductVariant $variant = null): CartItem
    {
        return CartItem::create([
            'user_id' => $this->user->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'quantity' => $quantity,
        ]);
    }

    protected function newAddress(array $overrides = []): array
    {
        return array_merge([
            'address_id' => 'new',
            'name' => 'Sara Ali',
            'phone' => '0123456789',
            'address_line' => '12 Nile St',
            'city' => 'Cairo',
            'state' => 'Cairo',
            'country' => 'Egypt',
            'postal_code' => '11511',
            'save_address' => '1',
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
        ], $overrides);
    }

    public function test_guest_is_sent_to_login_and_returned_to_checkout_after_login(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('login'));

        $user = User::factory()->create(['password' => 'secret123', 'status' => 1]);

        $this->postJson(route('login.store'), ['email' => $user->email, 'password' => 'secret123'])
            ->assertOk()
            ->assertJson(['redirect' => route('checkout.index')]);
    }

    public function test_empty_cart_redirects_back_to_cart(): void
    {
        $this->actingAs($this->user)
            ->get(route('checkout.index'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('error', 'Your cart is empty.');
    }

    public function test_checkout_page_shows_items_addresses_and_shipping_prices(): void
    {
        $product = $this->product(['name' => 'Desk Lamp', 'price' => 40]);
        $this->cart($product, 2);
        Address::create(['user_id' => $this->user->id, 'name' => 'Home', 'phone' => '1', 'address_line' => '5 Tahrir Sq', 'city' => 'Cairo', 'country' => 'Egypt', 'is_default' => true]);

        $this->actingAs($this->user)
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Desk Lamp')
            ->assertSee('$80.00')
            ->assertSee('5 Tahrir Sq')
            ->assertSee('Standard Delivery')
            ->assertSee('Free on orders over $100.00')
            ->assertSee('Cash on Delivery');
    }

    public function test_placing_order_saves_order_lowers_stock_and_clears_cart(): void
    {
        $plain = $this->product(['name' => 'Mug', 'price' => 30, 'stock' => 5]);
        $shirt = $this->product(['name' => 'Shirt', 'price' => 99, 'stock' => 0]);
        $variant = ProductVariant::create(['product_id' => $shirt->id, 'size' => 'L', 'sku' => 'SH-L', 'price' => 25, 'stock' => 4, 'status' => true]);

        $this->cart($plain, 2);
        $this->cart($shirt, 1, $variant);

        $response = $this->actingAs($this->user)->post(route('checkout.store'), $this->newAddress());

        $order = Order::firstOrFail();
        $response->assertRedirect(route('checkout.success', $order));

        // 2×30 + 25 = 85, below the $100 free-shipping line, so standard costs $10.
        $this->assertSame('85.00', $order->subtotal);
        $this->assertSame('10.00', $order->shipping_cost);
        $this->assertSame('95.00', $order->grand_total);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('Cairo', $order->shipping_city);
        $this->assertSame($this->user->email, $order->shipping_email);
        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_name' => 'Shirt', 'size' => 'L', 'sku' => 'SH-L', 'price' => 25, 'quantity' => 1]);

        $this->assertSame(3, $plain->fresh()->stock);
        $this->assertSame(2, $plain->fresh()->sales_count);
        $this->assertSame(3, $variant->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('addresses', ['user_id' => $this->user->id, 'city' => 'Cairo', 'is_default' => true]);

        Mail::assertSent(OrderPlacedMail::class, fn ($mail) => $mail->hasTo($this->user->email) && $mail->order->is($order));

        $this->actingAs($this->user)
            ->get(route('checkout.success', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('$95.00');
    }

    public function test_order_uses_coupon_records_usage_and_enforces_per_user_limit(): void
    {
        $coupon = Coupon::create(['code' => 'ONCE', 'type' => 'fixed', 'value' => 20, 'usage_limit_per_user' => 1, 'status' => true]);
        $product = $this->product(['price' => 120]);
        $this->cart($product, 1);
        $address = Address::create(['user_id' => $this->user->id, 'name' => 'Home', 'phone' => '1', 'address_line' => 'x', 'city' => 'Giza', 'country' => 'Egypt']);

        $this->actingAs($this->user)->postJson(route('cart.coupon.apply'), ['code' => 'ONCE'])->assertOk();

        $this->actingAs($this->user)
            ->post(route('checkout.store'), ['address_id' => (string) $address->id, 'shipping_method' => 'standard', 'payment_method' => 'cod'])
            ->assertRedirect();

        $order = Order::firstOrFail();
        // 120 - 20 = 100 reaches the free-shipping line.
        $this->assertSame('20.00', $order->discount);
        $this->assertSame('ONCE', $order->coupon_code);
        $this->assertSame('0.00', $order->shipping_cost);
        $this->assertSame('100.00', $order->grand_total);
        $this->assertSame('Giza', $order->shipping_city);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('coupon_usages', ['coupon_id' => $coupon->id, 'user_id' => $this->user->id, 'order_id' => $order->id]);
        $this->assertNull(session('coupon_code'));

        $this->cart($product, 1);
        $this->actingAs($this->user)
            ->postJson(route('cart.coupon.apply'), ['code' => 'ONCE'])
            ->assertStatus(422)
            ->assertJson(['message' => 'You have already used this coupon.']);
    }

    public function test_out_of_stock_item_blocks_order_and_keeps_cart(): void
    {
        $product = $this->product(['name' => 'Rare Vase', 'stock' => 1]);
        $this->cart($product, 3);

        $this->actingAs($this->user)
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->newAddress())
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHas('error', 'Only 1 of "Rare Vase" left in stock. Please update your cart.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(1, $product->fresh()->stock);
        Mail::assertNothingSent();
    }

    public function test_validation_rejects_missing_fields_and_other_users_address(): void
    {
        $this->cart($this->product(), 1);
        $foreign = Address::create(['user_id' => User::factory()->create()->id, 'name' => 'X', 'phone' => '1', 'address_line' => 'x', 'city' => 'x', 'country' => 'x']);

        $this->actingAs($this->user)
            ->post(route('checkout.store'), ['address_id' => 'new', 'shipping_method' => 'teleport', 'payment_method' => 'bitcoin'])
            ->assertSessionHasErrors(['name', 'phone', 'address_line', 'city', 'country', 'shipping_method', 'payment_method']);

        $this->actingAs($this->user)
            ->post(route('checkout.store'), ['address_id' => (string) $foreign->id, 'shipping_method' => 'standard', 'payment_method' => 'cod'])
            ->assertSessionHasErrors(['address_id']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_success_page_is_private_to_order_owner(): void
    {
        $this->cart($this->product(), 1);
        $this->actingAs($this->user)->post(route('checkout.store'), $this->newAddress());
        $order = Order::firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('checkout.success', $order))
            ->assertNotFound();
    }
}
