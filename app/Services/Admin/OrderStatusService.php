<?php

namespace App\Services\Admin;

use App\Mail\OrderShippedMail;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;
use InvalidArgumentException;

class OrderStatusService
{
    /**
     * Move an order to a new status and write it to the status history, in one transaction.
     *
     * - shipped:   courier_name and tracking_number are required; the shipment record is saved.
     * - delivered: the shipment gets its delivered date; a cash-on-delivery order becomes paid.
     * - cancelled: stock goes back, sales_count goes down and the coupon use is released.
     *
     * After a move to shipped the customer is emailed the tracking details. A failed email does not undo the change:
     * email_sent is false then (and null when the new status sends no email).
     *
     * @param  array{comment?: string|null, courier_name?: string|null, tracking_number?: string|null, tracking_url?: string|null}  $data
     *
     * @return array{order: Order, email_sent: bool|null}
     *
     * @throws InvalidArgumentException when the move is not allowed or shipping details are missing
     */
    public function changeStatus(Order $order, string $status, array $data = [], ?User $changedBy = null): array
    {
        if (! array_key_exists($status, $order->allowedNextStatuses())) {
            throw new InvalidArgumentException(sprintf(
                'An order that is %s cannot be changed to %s.',
                strtolower($order->statusLabel()),
                strtolower(Order::STATUSES[$status] ?? $status)
            ));
        }

        if ($status === 'shipped' && (blank($data['courier_name'] ?? null) || blank($data['tracking_number'] ?? null))) {
            throw new InvalidArgumentException('Courier name and tracking number are required to mark an order as shipped.');
        }

        DB::transaction(function () use ($order, $status, $data, $changedBy) {
            // Re-read under lock so two admins cannot change the same order at once.
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! array_key_exists($status, $locked->allowedNextStatuses())) {
                throw new InvalidArgumentException('This order was changed by someone else. Please reload the page.');
            }

            $updates = ['order_status' => $status];

            match ($status) {
                'shipped' => $this->saveShipment($locked, $data),
                'delivered' => $this->markDelivered($locked, $updates),
                'cancelled' => $this->cancel($locked),
                default => null,
            };

            $locked->update($updates);

            $locked->statusHistories()->create([
                'status' => $status,
                'comment' => $data['comment'] ?? null,
                'changed_by' => $changedBy?->id,
            ]);
        });

        $order->refresh();

        return [
            'order' => $order,
            'email_sent' => $status === 'shipped' ? $this->sendShippedEmail($order) : null,
        ];
    }

    /**
     * Email the customer that the order shipped. Returns false (and logs why) when sending fails.
     */
    public function sendShippedEmail(Order $order): bool
    {
        try {
            Mail::to($order->shipping_email)->send(new OrderShippedMail($order->load(['items', 'shipment'])));

            return true;
        } catch (Throwable $e) {
            Log::error('Shipping email failed: ' . $e->getMessage(), ['order' => $order->order_number]);

            return false;
        }
    }

    /**
     * Save or correct the courier details of an order that is already shipped.
     */
    public function updateTracking(Order $order, array $data): void
    {
        if (! $order->shipment) {
            throw new InvalidArgumentException('This order has no shipment yet.');
        }

        $order->shipment->update([
            'courier_name' => $data['courier_name'],
            'tracking_number' => $data['tracking_number'],
            'tracking_url' => $data['tracking_url'] ?? null,
        ]);
    }

    protected function saveShipment(Order $order, array $data): void
    {
        $order->shipment()->updateOrCreate([], [
            'courier_name' => $data['courier_name'],
            'tracking_number' => $data['tracking_number'],
            'tracking_url' => $data['tracking_url'] ?? null,
            'shipped_at' => now(),
        ]);
    }

    protected function markDelivered(Order $order, array &$updates): void
    {
        $order->shipment?->update(['delivered_at' => now()]);

        if ($order->payment_method === 'cod' && $order->payment_status === 'pending') {
            $updates['payment_status'] = 'paid';
            $updates['paid_at'] = now();
        }
    }

    protected function cancel(Order $order): void
    {
        // Stock and the coupon were only taken if the order got that far (an unpaid PayPal order did not).
        if ($order->stock_reduced_at === null) {
            return;
        }

        foreach ($order->items as $item) {
            if ($item->product_variant_id && $variant = ProductVariant::find($item->product_variant_id)) {
                $variant->increment('stock', $item->quantity);
            } elseif (! $item->product_variant_id && $item->product_id && $product = Product::find($item->product_id)) {
                $product->increment('stock', $item->quantity);
            }

            if ($item->product_id) {
                Product::whereKey($item->product_id)->where('sales_count', '>=', $item->quantity)->decrement('sales_count', $item->quantity);
            }
        }

        if ($order->coupon_id && CouponUsage::where('order_id', $order->id)->delete() > 0) {
            Coupon::whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
        }

        $order->stock_reduced_at = null;
    }
}
