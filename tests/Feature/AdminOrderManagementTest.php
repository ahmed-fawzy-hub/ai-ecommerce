<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Admin\OrderStatusService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class AdminOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['name' => 'Admin Person']);
    }

    protected function order(array $overrides = [], ?User $customer = null): Order
    {
        $customer ??= User::factory()->create();

        return Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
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
            'shipping_email' => $customer->email,
            'shipping_address_line' => '12 Nile St',
            'shipping_city' => 'Cairo',
            'shipping_country' => 'Egypt',
        ], $overrides));
    }

    public function test_orders_list_shows_orders_and_filters_by_status(): void
    {
        $pending = $this->order(['shipping_name' => 'Pending Customer']);
        $shipped = $this->order(['order_status' => 'shipped', 'shipping_name' => 'Shipped Customer']);

        $this->actingAs($this->admin);

        Livewire::test(ListOrders::class)
            ->assertCanSeeTableRecords([$pending, $shipped])
            ->searchTable('Shipped Customer')
            ->assertCanSeeTableRecords([$shipped])
            ->assertCanNotSeeTableRecords([$pending]);

        Livewire::test(ListOrders::class)
            ->filterTable('order_status', 'pending')
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$shipped]);

        $this->assertSame('1', OrderResource::getNavigationBadge());
        $this->assertFalse(OrderResource::canCreate());
    }

    public function test_view_page_shows_order_details(): void
    {
        $order = $this->order(['coupon_code' => 'SAVE10', 'discount' => 8, 'notes' => 'Ring the bell']);
        $order->items()->create(['product_name' => 'Desk Lamp', 'size' => 'Large', 'sku' => 'DL-1', 'price' => 40, 'quantity' => 2, 'total' => 80]);
        $order->statusHistories()->create(['status' => 'pending', 'comment' => 'Order placed by customer.']);

        $this->actingAs($this->admin);

        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Desk Lamp')
            ->assertSee('Size: Large')
            ->assertSee('Ring the bell')
            ->assertSee('Discount (SAVE10)')
            ->assertSee('12 Nile St, Cairo, Egypt')
            ->assertSee('Order placed by customer.');
    }

    public function test_admin_ships_order_with_tracking_then_delivers_it(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin);

        // Shipping without courier details fails validation.
        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('updateStatus'), ['status' => 'shipped'])
            ->assertHasFormErrors(['courier_name' => 'required', 'tracking_number' => 'required']);

        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('updateStatus'), [
                'status' => 'shipped',
                'courier_name' => 'Aramex',
                'tracking_number' => 'ARX123',
                'tracking_url' => 'https://track.example.com/ARX123',
                'comment' => 'Packed and handed to courier.',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Order status updated to Shipped');

        $order->refresh();
        $this->assertSame('shipped', $order->order_status);
        $this->assertDatabaseHas('order_shipments', ['order_id' => $order->id, 'courier_name' => 'Aramex', 'tracking_number' => 'ARX123']);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'shipped', 'changed_by' => $this->admin->id, 'comment' => 'Packed and handed to courier.']);

        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('editTracking'), ['courier_name' => 'DHL', 'tracking_number' => 'DHL999'])
            ->assertHasNoFormErrors();
        $this->assertSame('DHL999', $order->shipment()->first()->tracking_number);

        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('updateStatus'), ['status' => 'delivered'])
            ->assertHasNoFormErrors();

        $order->refresh();
        $this->assertSame('delivered', $order->order_status);
        $this->assertSame('paid', $order->payment_status); // cash collected on delivery
        $this->assertNotNull($order->shipment->delivered_at);

        // Final status: no more updates offered.
        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->assertActionHidden(TestAction::make('updateStatus'));

        // Customer sees the tracking and history.
        $this->actingAs($order->user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Shipment Tracking')
            ->assertSee('DHL999')
            ->assertSee('Packed and handed to courier.')
            ->assertSeeInOrder(['Delivered', 'Shipped']);
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $service = app(OrderStatusService::class);
        $order = $this->order(['order_status' => 'shipped']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('An order that is shipped cannot be changed to pending.');

        $service->changeStatus($order, 'pending');
    }

    public function test_cancelling_restores_stock_sales_and_coupon(): void
    {
        $category = Category::create(['name' => 'General', 'slug' => 'general', 'status' => true]);
        $mug = Product::create(['category_id' => $category->id, 'name' => 'Mug', 'slug' => 'mug', 'price' => 30, 'sku' => 'MUG', 'stock' => 3, 'sales_count' => 2, 'status' => true]);
        $shirt = Product::create(['category_id' => $category->id, 'name' => 'Shirt', 'slug' => 'shirt', 'price' => 25, 'sku' => 'SH', 'stock' => 0, 'sales_count' => 1, 'status' => true]);
        $variant = ProductVariant::create(['product_id' => $shirt->id, 'size' => 'L', 'sku' => 'SH-L', 'price' => 25, 'stock' => 3, 'status' => true]);
        $coupon = Coupon::create(['code' => 'SAVE5', 'type' => 'fixed', 'value' => 5, 'used_count' => 1, 'status' => true]);

        $order = $this->order(['coupon_id' => $coupon->id, 'coupon_code' => 'SAVE5', 'discount' => 5, 'stock_reduced_at' => now()]);
        $order->items()->create(['product_id' => $mug->id, 'product_name' => 'Mug', 'price' => 30, 'quantity' => 2, 'total' => 60]);
        $order->items()->create(['product_id' => $shirt->id, 'product_variant_id' => $variant->id, 'product_name' => 'Shirt', 'size' => 'L', 'price' => 25, 'quantity' => 1, 'total' => 25]);
        CouponUsage::create(['coupon_id' => $coupon->id, 'user_id' => $order->user_id, 'order_id' => $order->id]);

        $this->actingAs($this->admin);
        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('updateStatus'), ['status' => 'cancelled', 'comment' => 'Customer asked to cancel.'])
            ->assertHasNoFormErrors();

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(5, $mug->fresh()->stock);
        $this->assertSame(0, $mug->fresh()->sales_count);
        $this->assertSame(4, $variant->fresh()->stock);
        $this->assertSame(0, $shirt->fresh()->stock); // parent stock untouched for variant items
        $this->assertSame(0, $shirt->fresh()->sales_count);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertDatabaseCount('coupon_usages', 0);
    }

    public function test_checkout_writes_first_history_entry(): void
    {
        $customer = User::factory()->create();
        $category = Category::create(['name' => 'General', 'slug' => 'general', 'status' => true]);
        $product = Product::create(['category_id' => $category->id, 'name' => 'Mug', 'slug' => 'mug', 'price' => 30, 'sku' => 'MUG', 'stock' => 3, 'status' => true]);
        \App\Models\CartItem::create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        \Illuminate\Support\Facades\Mail::fake();

        $this->actingAs($customer)->post(route('checkout.store'), [
            'address_id' => 'new', 'name' => 'A', 'phone' => '1', 'address_line' => 'x', 'city' => 'Cairo', 'country' => 'Egypt',
            'shipping_method' => 'standard', 'payment_method' => 'cod',
        ])->assertRedirect();

        $this->assertDatabaseHas('order_status_histories', ['status' => 'pending', 'comment' => 'Order placed by customer.', 'changed_by' => null]);
    }
}
