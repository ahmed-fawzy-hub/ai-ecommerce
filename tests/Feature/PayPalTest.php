<?php

namespace Tests\Feature;

use App\Mail\OrderPlacedMail;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Admin\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;
use Tests\TestCase;

class PayPalTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paypal.client_id' => 'test-client',
            'paypal.client_secret' => 'test-secret',
            'paypal.mode' => 'sandbox',
            'paypal.currency' => 'USD',
            'paypal.exchange_rate' => 1,
        ]);
        Mail::fake();

        $this->user = User::factory()->create();
        $category = Category::create(['name' => 'General', 'slug' => 'general', 'status' => true]);
        $this->product = Product::create(['category_id' => $category->id, 'name' => 'Desk Lamp', 'slug' => 'desk-lamp', 'price' => 45, 'sku' => 'DL', 'stock' => 5, 'status' => true]);
    }

    /** Fake PayPal: token, create order and a capture of $capturedValue. */
    protected function fakePayPal(string $capturedValue = '100.00', ?string $reference = null, string $status = 'COMPLETED'): void
    {
        Http::fake(function (Request $request) use ($capturedValue, $reference, $status) {
            if (str_ends_with($request->url(), '/v1/oauth2/token')) {
                return Http::response(['access_token' => 'token-123', 'expires_in' => 32400]);
            }

            if (str_ends_with($request->url(), '/v2/checkout/orders')) {
                return Http::response(['id' => 'PAYPAL-ORDER-1', 'status' => 'CREATED'], 201);
            }

            if (str_ends_with($request->url(), '/capture')) {
                $orderNumber = $reference ?? Order::first()->order_number;

                return Http::response([
                    'id' => 'PAYPAL-ORDER-1',
                    'status' => $status,
                    'payer' => ['email_address' => 'buyer@example.com'],
                    'purchase_units' => [[
                        'reference_id' => $orderNumber,
                        'payments' => ['captures' => [[
                            'id' => 'CAPTURE-9',
                            'status' => $status,
                            'amount' => ['currency_code' => 'USD', 'value' => $capturedValue],
                        ]]],
                    ]],
                ], 201);
            }

            return Http::response([], 404);
        });
    }

    /** Put 2 lamps in the cart and place a PayPal order: 90 + 10 shipping = 100. */
    protected function placePayPalOrder(): Order
    {
        CartItem::create(['user_id' => $this->user->id, 'product_id' => $this->product->id, 'quantity' => 2]);

        $this->actingAs($this->user)->post(route('checkout.store'), [
            'address_id' => 'new', 'name' => 'Sara', 'phone' => '1', 'address_line' => '12 Nile St', 'city' => 'Cairo', 'country' => 'Egypt',
            'shipping_method' => 'standard', 'payment_method' => 'paypal',
        ])->assertRedirect(route('paypal.show', Order::firstOrFail()));

        return Order::firstOrFail();
    }

    public function test_paypal_is_hidden_when_not_configured(): void
    {
        config(['paypal.client_id' => null]);
        CartItem::create(['user_id' => $this->user->id, 'product_id' => $this->product->id, 'quantity' => 1]);

        $this->actingAs($this->user)->get(route('checkout.index'))->assertOk()->assertDontSee('value="paypal"', false);

        $this->actingAs($this->user)->post(route('checkout.store'), [
            'address_id' => 'new', 'name' => 'Sara', 'phone' => '1', 'address_line' => 'x', 'city' => 'Cairo', 'country' => 'Egypt',
            'shipping_method' => 'standard', 'payment_method' => 'paypal',
        ])->assertSessionHasErrors('payment_method');
    }

    public function test_placing_paypal_order_waits_for_payment_without_touching_stock_or_cart(): void
    {
        $order = $this->placePayPalOrder();

        $this->assertSame('paypal', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertNull($order->stock_reduced_at);
        $this->assertSame(5, $this->product->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 1);
        Mail::assertNothingSent();

        $this->actingAs($this->user)
            ->get(route('paypal.show', $order))
            ->assertOk()
            ->assertSee('Complete your payment')
            ->assertSee('www.paypal.com/sdk/js?client-id=test-client&currency=USD', false)
            ->assertSee('$100.00');

        // Thank-you page sends unpaid orders back to the payment page.
        $this->actingAs($this->user)->get(route('checkout.success', $order))->assertRedirect(route('paypal.show', $order));

        // My Orders offers "Pay Now".
        $this->actingAs($this->user)->get(route('orders.index'))->assertSee(route('paypal.show', $order), false);
    }

    public function test_create_sends_the_order_amount_to_paypal(): void
    {
        $this->fakePayPal();
        $order = $this->placePayPalOrder();

        $this->actingAs($this->user)
            ->postJson(route('paypal.create', $order))
            ->assertOk()
            ->assertJson(['status' => true, 'id' => 'PAYPAL-ORDER-1']);

        $this->assertSame('PAYPAL-ORDER-1', $order->fresh()->paypal_order_id);

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkout/orders')
            && $request->hasHeader('Authorization', 'Bearer token-123')
            && $request['intent'] === 'CAPTURE'
            && $request['purchase_units'][0]['reference_id'] === $order->order_number
            && $request['purchase_units'][0]['amount'] === ['currency_code' => 'USD', 'value' => '100.00']);
    }

    public function test_exchange_rate_converts_the_amount(): void
    {
        config(['paypal.exchange_rate' => 0.02, 'paypal.currency' => 'USD']);
        $this->fakePayPal();
        $order = $this->placePayPalOrder();

        $this->actingAs($this->user)->postJson(route('paypal.create', $order))->assertOk();

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkout/orders')
            && $request['purchase_units'][0]['amount']['value'] === '2.00');
    }

    public function test_capture_completes_the_order(): void
    {
        $coupon = Coupon::create(['code' => 'FIVE', 'type' => 'fixed', 'value' => 5, 'status' => true]);
        $this->fakePayPal('95.00');
        session(['coupon_code' => 'FIVE']);
        $order = $this->placePayPalOrder();
        $this->assertSame('95.00', $order->grand_total);

        $this->actingAs($this->user)->postJson(route('paypal.create', $order))->assertOk();
        $this->actingAs($this->user)
            ->postJson(route('paypal.capture', $order))
            ->assertOk()
            ->assertJson(['status' => true, 'redirect' => route('checkout.success', $order)]);

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('processing', $order->order_status);
        $this->assertSame('CAPTURE-9', $order->payment_reference);
        $this->assertNotNull($order->paid_at);
        $this->assertNotNull($order->stock_reduced_at);
        $this->assertSame(3, $this->product->fresh()->stock);
        $this->assertSame(2, $this->product->fresh()->sales_count);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'status' => 'processing', 'comment' => 'Payment received via PayPal (transaction CAPTURE-9).']);
        Mail::assertSent(OrderPlacedMail::class);

        // Paying twice is refused.
        $this->actingAs($this->user)
            ->postJson(route('paypal.capture', $order))
            ->assertStatus(422)
            ->assertJson(['message' => 'This order is already paid.']);
    }

    public function test_capture_with_wrong_amount_is_rejected(): void
    {
        $this->fakePayPal('1.00');
        $order = $this->placePayPalOrder();
        $this->actingAs($this->user)->postJson(route('paypal.create', $order))->assertOk();

        $this->actingAs($this->user)
            ->postJson(route('paypal.capture', $order))
            ->assertStatus(422)
            ->assertJson(['message' => 'The PayPal payment did not match this order. Please contact us.']);

        $this->assertSame('pending', $order->fresh()->payment_status);
        $this->assertSame(5, $this->product->fresh()->stock);
    }

    public function test_sold_out_item_is_not_charged(): void
    {
        $this->fakePayPal();
        $order = $this->placePayPalOrder();
        $this->actingAs($this->user)->postJson(route('paypal.create', $order))->assertOk();

        $this->product->update(['stock' => 1]); // someone else bought them meanwhile

        $this->actingAs($this->user)
            ->postJson(route('paypal.capture', $order))
            ->assertStatus(422)
            ->assertJson(['message' => 'Only 1 of "Desk Lamp" left in stock. Please update your cart.']);

        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/capture'));
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    public function test_other_users_cannot_pay_or_view_the_payment_page(): void
    {
        $order = $this->placePayPalOrder();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('paypal.show', $order))->assertNotFound();
        $this->actingAs($stranger)->postJson(route('paypal.create', $order))->assertNotFound();
        $this->actingAs($stranger)->postJson(route('paypal.capture', $order))->assertNotFound();
    }

    public function test_admin_can_only_cancel_unpaid_paypal_order_and_stock_is_untouched(): void
    {
        $order = $this->placePayPalOrder();
        $service = app(OrderStatusService::class);

        $this->assertSame(['cancelled' => 'Cancelled'], $order->allowedNextStatuses());

        try {
            $service->changeStatus($order, 'shipped', ['courier_name' => 'X', 'tracking_number' => 'Y']);
            $this->fail('Unpaid PayPal order should not ship.');
        } catch (InvalidArgumentException) {
        }

        $service->changeStatus($order, 'cancelled');

        $this->assertSame('cancelled', $order->fresh()->order_status);
        $this->assertSame(5, $this->product->fresh()->stock); // nothing was taken, so nothing is added back
        $this->actingAs($this->user)->get(route('paypal.show', $order))->assertRedirect(route('orders.show', $order));
    }
}
