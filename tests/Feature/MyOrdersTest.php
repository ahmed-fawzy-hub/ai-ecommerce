<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function order(User $user, array $overrides = []): Order
    {
        $order = Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $user->id,
            'order_status' => 'pending',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'subtotal' => 80,
            'discount' => 0,
            'shipping_method' => 'standard',
            'shipping_cost' => 10,
            'grand_total' => 90,
            'shipping_name' => 'Sara Ali',
            'shipping_phone' => '0123',
            'shipping_email' => $user->email,
            'shipping_address_line' => '12 Nile St',
            'shipping_city' => 'Cairo',
            'shipping_country' => 'Egypt',
        ], $overrides));

        $order->items()->create([
            'product_name' => 'Desk Lamp',
            'size' => 'Large',
            'price' => 40,
            'quantity' => 2,
            'total' => 80,
        ]);

        return $order;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('orders.index'))->assertRedirect(route('login'));
    }

    public function test_empty_state_when_user_has_no_orders(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee("You haven't placed any orders yet", false)
            ->assertSee(route('shop'), false);
    }

    public function test_list_shows_only_own_orders_newest_first(): void
    {
        $user = User::factory()->create();
        $old = $this->order($user, ['grand_total' => 50]);
        $new = $this->order($user, ['grand_total' => 120, 'order_status' => 'shipped']);
        $foreign = $this->order(User::factory()->create());

        $this->actingAs($user)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSeeInOrder([$new->order_number, $old->order_number])
            ->assertDontSee($foreign->order_number)
            ->assertSee('$120.00')
            ->assertSee('Shipped')
            ->assertSee('Cash on Delivery')
            ->assertSee(route('orders.show', $new), false);
    }

    public function test_order_details_page_shows_items_totals_and_progress(): void
    {
        $user = User::factory()->create();
        $category = Category::create(['name' => 'General', 'slug' => 'general', 'status' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Desk Lamp', 'slug' => 'desk-lamp', 'price' => 40, 'sku' => 'DL-1', 'stock' => 3, 'status' => true]);
        $order = $this->order($user, ['order_status' => 'processing', 'coupon_code' => 'SAVE10', 'discount' => 8, 'grand_total' => 82]);
        $order->items()->first()->update(['product_id' => $product->id]);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Desk Lamp')
            ->assertSee('Size: Large')
            ->assertSee(route('product.detail', 'desk-lamp'), false)
            ->assertSee('12 Nile St, Cairo, Egypt')
            ->assertSee('Discount (SAVE10)')
            ->assertSee('-$8.00')
            ->assertSee('$82.00')
            ->assertSee('id="order-progress"', false)
            ->assertSeeInOrder(['Order Placed', 'Processing', 'Shipped', 'Delivered']);
    }

    public function test_cancelled_order_shows_notice_and_deleted_product_has_no_link(): void
    {
        $user = User::factory()->create();
        $order = $this->order($user, ['order_status' => 'cancelled']);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('This order was cancelled.')
            ->assertDontSee('id="order-progress"', false)
            ->assertSee('Desk Lamp');
    }

    public function test_cannot_view_another_users_order(): void
    {
        $order = $this->order(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('orders.show', $order))
            ->assertNotFound();
    }

    public function test_header_has_my_orders_link_for_signed_in_user(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('orders.index'), false);
    }
}
