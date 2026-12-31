<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    /**
     * Which statuses an order may move to from each status. Delivered and cancelled are final.
     */
    public const TRANSITIONS = [
        'pending' => ['processing', 'shipped', 'cancelled'],
        'processing' => ['shipped', 'cancelled'],
        'shipped' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public const PAYMENT_STATUSES = [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
    ];

    public const PAYMENT_METHODS = [
        'cod' => 'Cash on Delivery',
        'paypal' => 'PayPal',
    ];

    /**
     * Payment methods customers can choose right now (PayPal only when its keys are set).
     *
     * @return array<string, string>
     */
    public static function availablePaymentMethods(): array
    {
        return array_filter(
            self::PAYMENT_METHODS,
            fn (string $key) => $key !== 'paypal' || app(\App\Services\Frontend\PayPalService::class)->isConfigured(),
            ARRAY_FILTER_USE_KEY
        );
    }

    public function isAwaitingOnlinePayment(): bool
    {
        return $this->payment_method === 'paypal' && $this->payment_status !== 'paid' && $this->order_status !== 'cancelled';
    }

    protected $fillable = [
        'order_number',
        'user_id',
        'order_status',
        'payment_method',
        'payment_status',
        'paypal_order_id',
        'payment_reference',
        'paid_at',
        'stock_reduced_at',
        'subtotal',
        'coupon_id',
        'coupon_code',
        'discount',
        'shipping_method',
        'shipping_cost',
        'grand_total',
        'shipping_name',
        'shipping_phone',
        'shipping_email',
        'shipping_address_line',
        'shipping_city',
        'shipping_state',
        'shipping_country',
        'shipping_postal_code',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_at' => 'datetime',
            'stock_reduced_at' => 'datetime',
        ];
    }

    public static function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));
        } while (static::where('order_number', $number)->exists());

        return $number;
    }

    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function shipment()
    {
        return $this->hasOne(OrderShipment::class);
    }

    /**
     * Statuses this order can be moved to next.
     *
     * @return array<string, string>
     */
    public function allowedNextStatuses(): array
    {
        $next = self::TRANSITIONS[$this->order_status] ?? [];

        // An unpaid PayPal order can only be cancelled until the customer pays.
        if ($this->isAwaitingOnlinePayment()) {
            $next = array_intersect($next, ['cancelled']);
        }

        return array_intersect_key(self::STATUSES, array_flip($next));
    }

    /**
     * Filament colour name for a status.
     */
    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'processing' => 'info',
            'shipped' => 'primary',
            'delivered' => 'success',
            'cancelled' => 'danger',
            default => 'gray',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->order_status] ?? ucfirst($this->order_status);
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHODS[$this->payment_method] ?? strtoupper($this->payment_method);
    }

    /**
     * Tailwind classes for the status badge.
     */
    public function statusBadgeClasses(): string
    {
        return match ($this->order_status) {
            'pending' => 'bg-yellow-100 text-yellow-800',
            'processing' => 'bg-blue-100 text-blue-800',
            'shipped' => 'bg-indigo-100 text-indigo-800',
            'delivered' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst($this->payment_status);
    }

    public function shippingMethodLabel(): string
    {
        return app(\App\Services\Frontend\ShippingService::class)->label((string) $this->shipping_method);
    }

    public function shippingAddressOneLine(): string
    {
        return collect([$this->shipping_address_line, $this->shipping_city, $this->shipping_state, $this->shipping_postal_code, $this->shipping_country])
            ->filter()
            ->implode(', ');
    }
}
