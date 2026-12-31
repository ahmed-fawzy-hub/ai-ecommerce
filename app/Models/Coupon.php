<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    public const TYPE_PERCENTAGE = 'percentage';

    public const TYPE_FIXED = 'fixed';

    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'min_cart_amount',
        'max_discount',
        'usage_limit',
        'usage_limit_per_user',
        'used_count',
        'starts_at',
        'expires_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_cart_amount' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'usage_limit_per_user' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'status' => 'boolean',
        ];
    }

    public function usages()
    {
        return $this->hasMany(CouponUsage::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class);
    }

    /** True when the coupon only works on some categories or brands. */
    public function hasRestrictions(): bool
    {
        return $this->categories->isNotEmpty() || $this->brands->isNotEmpty();
    }

    /**
     * Does the coupon cover this product? Chosen categories include their subcategories.
     * With both categories and brands chosen, the product must match both.
     */
    public function appliesTo(Product $product): bool
    {
        if ($this->categories->isNotEmpty() && ! in_array((int) $product->category_id, $this->allowedCategoryIds(), true)) {
            return false;
        }

        return $this->brands->isEmpty() || $this->brands->contains('id', $product->brand_id);
    }

    /**
     * Total of the cart lines the coupon covers.
     *
     * @param  iterable<array{product: Product, total: float}>  $lines
     */
    public function eligibleSubtotal(iterable $lines): float
    {
        $total = 0.0;

        foreach ($lines as $line) {
            if ($this->appliesTo($line['product'])) {
                $total += (float) $line['total'];
            }
        }

        return round($total, 2);
    }

    /** @var array<int, int>|null */
    protected ?array $allowedCategoryIds = null;

    /** @return array<int, int> the chosen categories and all their subcategories */
    protected function allowedCategoryIds(): array
    {
        if ($this->allowedCategoryIds !== null) {
            return $this->allowedCategoryIds;
        }

        $byParent = Category::get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = $this->categories->pluck('id')->map(fn ($id) => (int) $id)->all();
        $queue = $ids;

        while ($queue) {
            foreach ($byParent->get(array_shift($queue), []) as $child) {
                if (! in_array((int) $child->id, $ids, true)) {
                    $ids[] = (int) $child->id;
                    $queue[] = (int) $child->id;
                }
            }
        }

        return $this->allowedCategoryIds = $ids;
    }

    /**
     * Random code like "SAVE-7KQ2XM", never used before. Letters and digits that are easy to read (no O/0, I/1).
     */
    public static function generateCode(string $prefix = ''): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?? '');

        do {
            $random = collect(range(1, 6))->map(fn () => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)])->implode('');
            $code = $prefix !== '' ? substr($prefix, 0, 20) . '-' . $random : $random;
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /**
     * Codes are stored upper-case, so "save10" and "SAVE10" are the same coupon.
     */
    protected function setCodeAttribute(?string $value): void
    {
        $this->attributes['code'] = strtoupper(trim((string) $value));
    }

    /**
     * Why this coupon cannot be used on a cart of $subtotal, or null when it can.
     * Pass $userId to also check the per-customer limit, and $eligibleSubtotal (the total of the products the
     * coupon covers) for coupons limited to categories or brands.
     */
    public function invalidReason(float $subtotal, ?int $userId = null, ?float $eligibleSubtotal = null): ?string
    {
        if (! $this->status) {
            return 'This coupon is not active.';
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'This coupon is not valid yet.';
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            return 'This coupon has expired.';
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'This coupon has reached its usage limit.';
        }

        if ($userId !== null && $this->usage_limit_per_user !== null
            && $this->usages()->where('user_id', $userId)->count() >= $this->usage_limit_per_user) {
            return 'You have already used this coupon.';
        }

        if ($subtotal <= 0) {
            return 'Your cart is empty.';
        }

        $restricted = $eligibleSubtotal !== null && $this->hasRestrictions();
        $amount = $restricted ? $eligibleSubtotal : $subtotal;

        if ($restricted && $amount <= 0) {
            return 'This coupon does not apply to the products in your cart. It is valid for: ' . $this->restrictionLabel() . '.';
        }

        if ($this->min_cart_amount !== null && $amount < (float) $this->min_cart_amount) {
            return $restricted
                ? 'This coupon needs at least $' . number_format((float) $this->min_cart_amount, 2) . ' of ' . $this->restrictionLabel() . ' products in your cart.'
                : 'A minimum cart amount of $' . number_format((float) $this->min_cart_amount, 2) . ' is required for this coupon.';
        }

        return null;
    }

    /**
     * The discount for a cart of $subtotal. Never more than the subtotal itself.
     */
    public function calculateDiscount(float $subtotal): float
    {
        $discount = $this->type === self::TYPE_PERCENTAGE
            ? $subtotal * ((float) $this->value / 100)
            : (float) $this->value;

        if ($this->type === self::TYPE_PERCENTAGE && $this->max_discount !== null && (float) $this->max_discount > 0) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return round(max(0, min($discount, $subtotal)), 2);
    }

    /** e.g. "Shoes, Bags / Nike" */
    public function restrictionLabel(): string
    {
        return collect([$this->categories->pluck('name')->implode(', '), $this->brands->pluck('name')->implode(', ')])
            ->filter()
            ->implode(' / ');
    }

    public function label(): string
    {
        return $this->type === self::TYPE_PERCENTAGE
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.') . '% off'
            : '$' . number_format((float) $this->value, 2) . ' off';
    }
}
