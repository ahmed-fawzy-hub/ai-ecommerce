<?php

namespace App\Services\Frontend;

use App\Mail\OrderPlacedMail;
use App\Models\Address;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckoutService
{
    public function __construct(
        protected CartService $cartService,
        protected CouponService $couponService,
        protected PayPalService $payPal,
        protected ShippingService $shipping,
    ) {}

    /**
     * What the checkout page shows.
     */
    public function getCheckoutData(User $user): array
    {
        $summary = $this->couponService->getSummary();
        $afterDiscount = $summary['total'];
        $shippingOptions = $this->getShippingOptions($afterDiscount);

        return [
            'lines' => $this->buildLines(CartItem::with(['product', 'variant'])->where('user_id', $user->id)->get()),
            'summary' => $summary,
            'shippingOptions' => $shippingOptions,
            'defaultShipping' => $this->shipping->defaultCode($shippingOptions),
            'addresses' => $user->addresses()->orderByDesc('is_default')->latest('id')->get(),
        ];
    }

    /**
     * Shipping methods with their cost for an order worth $amount (after discount).
     * Without a country every method is listed; the checkout page hides the ones that do not ship there.
     */
    public function getShippingOptions(float $amount, ?string $country = null): array
    {
        return $this->shipping->options($amount, $country);
    }

    /**
     * Turn the cart into an order: checks stock and the coupon again, saves the order and its items,
     * lowers stock, records the coupon use and empties the cart. Everything happens in one transaction.
     *
     * @param  array{address_id: string|int, name?: string, phone?: string, address_line?: string, city?: string, state?: string|null, country?: string, postal_code?: string|null, save_address?: bool, shipping_method: string, payment_method: string, notes?: string|null}  $data
     *
     * @throws Exception when the cart is empty, an item is out of stock or the address is not the user's
     */
    public function placeOrder(User $user, array $data): Order
    {
        $order = DB::transaction(function () use ($user, $data) {
            $cartItems = CartItem::where('user_id', $user->id)->get();

            if ($cartItems->isEmpty()) {
                throw new Exception('Your cart is empty.');
            }

            // Lock the stock rows so two orders cannot sell the same last item.
            $products = Product::whereIn('id', $cartItems->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');
            $variantIds = $cartItems->pluck('product_variant_id')->filter();
            $variants = $variantIds->isNotEmpty()
                ? ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
                : collect();

            $lines = [];
            $subtotal = 0.0;

            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);
                $variant = $item->product_variant_id ? $variants->get($item->product_variant_id) : null;

                if (! $product || ! $product->status || ($item->product_variant_id && (! $variant || ! $variant->status))) {
                    throw new Exception('A product in your cart is no longer available. Please review your cart.');
                }

                $stock = (int) ($variant ? $variant->stock : $product->stock);

                if ($item->quantity > $stock) {
                    throw new Exception($stock > 0
                        ? "Only {$stock} of \"{$product->name}\" left in stock. Please update your cart."
                        : "\"{$product->name}\" is out of stock. Please remove it from your cart.");
                }

                $price = $this->cartService->resolveUnitPrice($product, $variant);
                $lineTotal = round($price * $item->quantity, 2);
                $subtotal += $lineTotal;

                $lines[] = compact('item', 'product', 'variant', 'price', 'lineTotal');
            }

            $subtotal = round($subtotal, 2);

            [$coupon, $discount] = $this->resolveCoupon($user, $subtotal, array_map(fn ($l) => ['product' => $l['product'], 'total' => $l['lineTotal']], $lines));

            $afterDiscount = round($subtotal - $discount, 2);
            $address = $this->resolveAddress($user, $data);

            // The method must ship to this address and allow this order amount.
            $shippingOptions = $this->shipping->options($afterDiscount, $address['country'] ?? null, onlyAvailable: true);

            if (! isset($shippingOptions[$data['shipping_method']])) {
                throw new Exception('The chosen shipping method is not available for this address or order amount. Please choose another one.');
            }

            $shippingCost = $shippingOptions[$data['shipping_method']]['cost'];

            $order = Order::create([
                'order_number' => Order::generateOrderNumber(),
                'user_id' => $user->id,
                'order_status' => 'pending',
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'subtotal' => $subtotal,
                'coupon_id' => $coupon?->id,
                'coupon_code' => $coupon?->code,
                'discount' => $discount,
                'shipping_method' => $data['shipping_method'],
                'shipping_cost' => $shippingCost,
                'grand_total' => round($afterDiscount + $shippingCost, 2),
                'shipping_name' => $address['name'],
                'shipping_phone' => $address['phone'],
                'shipping_email' => $user->email,
                'shipping_address_line' => $address['address_line'],
                'shipping_city' => $address['city'],
                'shipping_state' => $address['state'] ?? null,
                'shipping_country' => $address['country'],
                'shipping_postal_code' => $address['postal_code'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_variant_id' => $line['variant']?->id,
                    'product_name' => $line['product']->name,
                    'sku' => $line['variant']?->sku ?? $line['product']->sku,
                    'size' => $line['variant']?->size,
                    'color' => $line['product']->color,
                    'image' => $line['product']->image,
                    'price' => $line['price'],
                    'quantity' => $line['item']->quantity,
                    'total' => $line['lineTotal'],
                ]);
            }

            if ($order->payment_method === 'paypal') {
                // Nothing is taken from stock, the coupon or the cart until PayPal confirms the payment.
                $order->statusHistories()->create(['status' => 'pending', 'comment' => 'Order placed. Awaiting PayPal payment.']);

                return $order;
            }

            $order->statusHistories()->create(['status' => 'pending', 'comment' => 'Order placed by customer.']);
            $this->reduceStock($order, $this->lockAndCheckStock($order));
            $this->recordCouponUse($order);
            CartItem::where('user_id', $user->id)->delete();

            return $order;
        });

        if ($order->payment_method !== 'paypal') {
            session()->forget(CouponService::SESSION_KEY);
            $this->sendConfirmation($order);
        }

        return $order;
    }

    /**
     * Start (or restart) the PayPal payment of an unpaid PayPal order. Returns PayPal's order id.
     *
     * @throws Exception when the order cannot be paid
     */
    public function startPayPalPayment(Order $order): string
    {
        $this->assertPayableWithPayPal($order);

        // Fail early, before the customer pays, when an item sold out in the meantime.
        DB::transaction(fn () => $this->lockAndCheckStock($order));

        $paypalOrderId = $this->payPal->createOrder($order);
        $order->update(['paypal_order_id' => $paypalOrderId]);

        return $paypalOrderId;
    }

    /**
     * Capture the approved PayPal payment and complete the order: stock goes down, the coupon use is recorded,
     * the ordered items leave the cart and the order becomes paid and processing.
     *
     * @throws Exception when the order cannot be paid, an item sold out, or PayPal refuses
     */
    public function completePayPalPayment(Order $order): Order
    {
        $this->assertPayableWithPayPal($order);

        if (blank($order->paypal_order_id)) {
            throw new Exception('Please start the PayPal payment first.');
        }

        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->payment_status === 'paid') {
                throw new Exception('This order is already paid.');
            }

            // Check stock before taking the money, so a sold-out item never gets charged.
            $stockRows = $this->lockAndCheckStock($locked);
            $capture = $this->payPal->captureOrder($locked);

            $this->reduceStock($locked, $stockRows);
            $this->recordCouponUse($locked);

            $locked->update([
                'payment_status' => 'paid',
                'payment_reference' => $capture['capture_id'],
                'paid_at' => now(),
                'order_status' => 'processing',
            ]);
            $locked->statusHistories()->create([
                'status' => 'processing',
                'comment' => 'Payment received via PayPal (transaction ' . $capture['capture_id'] . ').',
            ]);

            foreach ($locked->items as $item) {
                CartItem::where('user_id', $locked->user_id)
                    ->where('product_id', $item->product_id)
                    ->where('product_variant_id', $item->product_variant_id)
                    ->delete();
            }
        });

        session()->forget(CouponService::SESSION_KEY);
        $order->refresh();
        $this->sendConfirmation($order);

        return $order;
    }

    protected function assertPayableWithPayPal(Order $order): void
    {
        if ($order->payment_method !== 'paypal') {
            throw new Exception('This order is not paid with PayPal.');
        }

        if ($order->payment_status === 'paid') {
            throw new Exception('This order is already paid.');
        }

        if ($order->order_status === 'cancelled') {
            throw new Exception('This order was cancelled.');
        }

        if (! $this->payPal->isConfigured()) {
            throw new Exception('PayPal payments are not available right now.');
        }
    }

    /**
     * Lock the stock rows of the order's items and make sure every item is still available.
     * Call inside a transaction.
     *
     * @return array{products: \Illuminate\Support\Collection, variants: \Illuminate\Support\Collection}
     *
     * @throws Exception
     */
    protected function lockAndCheckStock(Order $order): array
    {
        $items = $order->items()->get();
        $products = Product::whereIn('id', $items->pluck('product_id')->filter())->lockForUpdate()->get()->keyBy('id');
        $variantIds = $items->pluck('product_variant_id')->filter();
        $variants = $variantIds->isNotEmpty()
            ? ProductVariant::whereIn('id', $variantIds)->lockForUpdate()->get()->keyBy('id')
            : collect();

        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            $variant = $item->product_variant_id ? $variants->get($item->product_variant_id) : null;

            if (! $product || ! $product->status || ($item->product_variant_id && (! $variant || ! $variant->status))) {
                throw new Exception("\"{$item->product_name}\" is no longer available.");
            }

            $stock = (int) ($variant ? $variant->stock : $product->stock);

            if ($item->quantity > $stock) {
                throw new Exception($stock > 0
                    ? "Only {$stock} of \"{$item->product_name}\" left in stock. Please update your cart."
                    : "\"{$item->product_name}\" is out of stock. Please remove it from your cart.");
            }
        }

        return compact('products', 'variants');
    }

    protected function reduceStock(Order $order, array $rows): void
    {
        foreach ($order->items()->get() as $item) {
            $product = $rows['products']->get($item->product_id);
            $variant = $item->product_variant_id ? $rows['variants']->get($item->product_variant_id) : null;

            ($variant ?? $product)->decrement('stock', $item->quantity);
            $product->increment('sales_count', $item->quantity);
        }

        $order->update(['stock_reduced_at' => now()]);
    }

    protected function recordCouponUse(Order $order): void
    {
        if (! $order->coupon_id || CouponUsage::where('order_id', $order->id)->exists()) {
            return;
        }

        Coupon::whereKey($order->coupon_id)->increment('used_count');
        CouponUsage::create(['coupon_id' => $order->coupon_id, 'user_id' => $order->user_id, 'order_id' => $order->id]);
    }

    protected function sendConfirmation(Order $order): void
    {
        try {
            Mail::to($order->shipping_email)->send(new OrderPlacedMail($order->load('items')));
        } catch (Exception $e) {
            Log::error('Order confirmation email failed: ' . $e->getMessage(), ['order' => $order->order_number]);
        }
    }

    /**
     * The applied coupon, checked again under lock. A coupon that stopped qualifying is dropped, not an error.
     *
     * @return array{0: Coupon|null, 1: float}
     */
    protected function resolveCoupon(User $user, float $subtotal, array $lines = []): array
    {
        $code = session(CouponService::SESSION_KEY);

        if (! $code) {
            return [null, 0.0];
        }

        $coupon = Coupon::where('code', $code)->lockForUpdate()->first();

        if (! $coupon) {
            return [null, 0.0];
        }

        $coupon->load(['categories:id,name', 'brands:id,name']);
        $eligible = $coupon->eligibleSubtotal($lines);

        if ($coupon->invalidReason($subtotal, $user->id, $eligible) !== null) {
            return [null, 0.0];
        }

        return [$coupon, $coupon->calculateDiscount($coupon->hasRestrictions() ? $eligible : $subtotal)];
    }

    /**
     * The delivery address: a saved one of this user, or the new one typed in (saved to the address book if asked).
     *
     * @throws Exception
     */
    protected function resolveAddress(User $user, array $data): array
    {
        $fields = ['name', 'phone', 'address_line', 'city', 'state', 'country', 'postal_code'];

        if ($data['address_id'] !== 'new') {
            $address = $user->addresses()->find((int) $data['address_id']);

            if (! $address) {
                throw new Exception('Please choose a valid delivery address.');
            }

            return $address->only($fields);
        }

        $address = collect($data)->only($fields)->all();

        if (! empty($data['save_address'])) {
            $user->addresses()->create($address + ['is_default' => ! $user->addresses()->exists()]);
        }

        return $address;
    }

    /**
     * Cart rows ready for display.
     *
     * @return Collection<int, array{product: Product, variant: ProductVariant|null, quantity: int, price: float, total: float}>
     */
    protected function buildLines(Collection $cartItems): Collection
    {
        return $cartItems
            ->filter(fn (CartItem $item) => $item->product !== null)
            ->map(function (CartItem $item) {
                $price = $this->cartService->resolveUnitPrice($item->product, $item->variant);

                return [
                    'product' => $item->product,
                    'variant' => $item->variant,
                    'quantity' => (int) $item->quantity,
                    'price' => $price,
                    'total' => round($price * $item->quantity, 2),
                ];
            })
            ->values();
    }
}
