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
use RuntimeException;
use Tests\TestCase;

class ShippingEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function order(array $overrides = []): Order
    {
        $customer = User::factory()->create();

        $order = Order::create(array_merge([
            'order_number' => Order::generateOrderNumber(),
            'user_id' => $customer->id,
            'order_status' => 'processing',
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'subtotal' => 80,
            'discount' => 0,
            'shipping_method' => 'standard',
            'shipping_cost' => 10,
            'grand_total' => 90,
            'shipping_name' => 'Sara Ali',
            'shipping_phone' => '0123',
            'shipping_email' => 'sara@example.com',
            'shipping_address_line' => '12 Nile St',
            'shipping_city' => 'Cairo',
            'shipping_country' => 'Egypt',
        ], $overrides));
        $order->items()->create(['product_name' => 'Desk Lamp', 'size' => 'Large', 'price' => 40, 'quantity' => 2, 'total' => 80]);

        return $order;
    }

    protected function ship(Order $order): array
    {
        return app(OrderStatusService::class)->changeStatus($order, 'shipped', [
            'courier_name' => 'Aramex',
            'tracking_number' => 'ARX123',
            'tracking_url' => 'https://track.example.com/ARX123',
        ]);
    }

    public function test_customer_is_emailed_when_order_ships(): void
    {
        Mail::fake();
        $order = $this->order();

        $result = $this->ship($order);

        $this->assertTrue($result['email_sent']);
        Mail::assertSent(OrderShippedMail::class, fn (OrderShippedMail $mail) => $mail->hasTo('sara@example.com')
            && $mail->order->is($order)
            && $mail->hasSubject("Your order {$order->order_number} has shipped"));
    }

    public function test_email_contains_tracking_items_and_order_link(): void
    {
        $order = $this->order();
        Mail::fake();
        $this->ship($order);

        $html = (new OrderShippedMail($order->fresh()->load(['items', 'shipment'])))->render();

        $this->assertStringContainsString('Aramex', $html);
        $this->assertStringContainsString('ARX123', $html);
        $this->assertStringContainsString('https://track.example.com/ARX123', $html);
        $this->assertStringContainsString('Desk Lamp (Large)', $html);
        $this->assertStringContainsString('12 Nile St, Cairo, Egypt', $html);
        $this->assertStringContainsString('$90.00', $html); // cash to prepare on delivery
        $this->assertStringContainsString(route('orders.show', $order), $html);
    }

    public function test_other_status_changes_send_no_shipping_email(): void
    {
        Mail::fake();
        $order = $this->order(['order_status' => 'pending']);

        $result = app(OrderStatusService::class)->changeStatus($order, 'processing');

        $this->assertNull($result['email_sent']);
        Mail::assertNothingSent();
    }

    public function test_failed_email_still_ships_order_and_warns_admin(): void
    {
        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));
        $order = $this->order();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('updateStatus'), [
                'status' => 'shipped',
                'courier_name' => 'Aramex',
                'tracking_number' => 'ARX123',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Shipping email could not be sent');

        $this->assertSame('shipped', $order->fresh()->order_status);
        $this->assertDatabaseHas('order_shipments', ['order_id' => $order->id, 'tracking_number' => 'ARX123']);
    }

    public function test_admin_can_resend_shipping_email(): void
    {
        Mail::fake();
        $order = $this->order();
        $this->ship($order);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ViewOrder::class, ['record' => $order->order_number])
            ->callAction(TestAction::make('resendShippingEmail'))
            ->assertNotified('Shipping email sent');

        Mail::assertSent(OrderShippedMail::class, 2);
    }
}
