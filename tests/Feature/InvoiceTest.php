<?php

namespace Tests\Feature;

use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Mail\OrderShippedMail;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\OrderStatusService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = User::factory()->create();
        $this->order = Order::create([
            'order_number' => 'ORD-20261230-ABC123',
            'user_id' => $this->customer->id,
            'order_status' => 'processing',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'subtotal' => 85,
            'coupon_code' => 'SAVE5',
            'discount' => 5,
            'shipping_method' => 'standard',
            'shipping_cost' => 10,
            'grand_total' => 90,
            'shipping_name' => 'Sara Ali',
            'shipping_phone' => '0123',
            'shipping_email' => 'sara@example.com',
            'shipping_address_line' => '12 Nile St',
            'shipping_city' => 'Cairo',
            'shipping_country' => 'Egypt',
            'notes' => 'Ring the bell',
        ]);
        $this->order->items()->create(['product_name' => 'Desk Lamp', 'sku' => 'DL-1', 'size' => 'Large', 'price' => 30, 'quantity' => 2, 'total' => 60]);
        $this->order->items()->create(['product_name' => 'Mug', 'price' => 25, 'quantity' => 1, 'total' => 25]);
    }

    public function test_customer_can_view_own_invoice(): void
    {
        $this->actingAs($this->customer)
            ->get(route('orders.invoice', $this->order))
            ->assertOk()
            ->assertSee('INVOICE')
            ->assertSee('#ORD-20261230-ABC123')
            ->assertSee(config('shop.store.name'))
            ->assertSee('Sara Ali')
            ->assertSeeInOrder(['Desk Lamp', 'Size: Large', 'DL-1', '$30.00', '2', '$60.00'])
            ->assertSee('Mug')
            ->assertSee('Discount (SAVE5)')
            ->assertSee('-$5.00')
            ->assertSee('$90.00')
            ->assertSee('Amount due on delivery')
            ->assertSee('Ring the bell')
            ->assertSee('window.print()', false)
            ->assertSee(route('orders.show', $this->order), false)
            ->assertDontSee('CANCELLED');
    }

    public function test_invoice_is_private(): void
    {
        $this->get(route('orders.invoice', $this->order))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('orders.invoice', $this->order))
            ->assertNotFound();

        // Customers cannot use the admin invoice route either.
        $this->actingAs($this->customer)
            ->get(route('admin.orders.invoice', $this->order))
            ->assertForbidden();
    }

    public function test_admin_can_view_any_invoice_and_open_it_from_the_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.orders.invoice', $this->order))
            ->assertOk()
            ->assertSee('#ORD-20261230-ABC123')
            ->assertSee('/admin/orders/ORD-20261230-ABC123', false); // back link to the admin order page

        $this->actingAs($admin);
        Livewire::test(ViewOrder::class, ['record' => $this->order->order_number])
            ->assertActionHasUrl(TestAction::make('printInvoice'), route('admin.orders.invoice', $this->order))
            ->assertActionShouldOpenUrlInNewTab(TestAction::make('printInvoice'));
    }

    public function test_cancelled_and_paid_orders_are_marked(): void
    {
        $this->order->update(['order_status' => 'cancelled']);
        $this->actingAs($this->customer)
            ->get(route('orders.invoice', $this->order))
            ->assertSee('CANCELLED');

        $this->order->update(['order_status' => 'delivered', 'payment_status' => 'paid']);
        $this->actingAs($this->customer)
            ->get(route('orders.invoice', $this->order))
            ->assertSee('Paid')
            ->assertDontSee('Amount due on delivery');
    }

    public function test_order_page_and_shipping_email_link_to_invoice(): void
    {
        $this->actingAs($this->customer)
            ->get(route('orders.show', $this->order))
            ->assertOk()
            ->assertSee(route('orders.invoice', $this->order), false);

        Mail::fake();
        app(OrderStatusService::class)->changeStatus($this->order, 'shipped', ['courier_name' => 'Aramex', 'tracking_number' => 'ARX1']);

        $html = (new OrderShippedMail($this->order->fresh()->load(['items', 'shipment'])))->render();
        $this->assertStringContainsString(route('orders.invoice', $this->order), $html);
        $this->assertStringContainsString('Download Invoice', $html);
    }
}
