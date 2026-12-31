<?php

namespace App\Services\Frontend;

use App\Models\Coupon;
use Exception;

/**
 * The applied coupon lives in session('coupon_code') and is checked again every time the totals
 * are read, so it drops off by itself when the cart changes and no longer qualifies.
 */
class CouponService
{
    public const SESSION_KEY = 'coupon_code';

    public function __construct(
        protected CartService $cartService,
    ) {}

    /**
     * Apply a code to the current cart.
     *
     * @throws Exception when the code is unknown or does not qualify
     */
    public function apply(string $code): array
    {
        $coupon = Coupon::where('code', strtoupper(trim($code)))->first();

        if (! $coupon) {
            throw new Exception('Invalid coupon code.');
        }

        $lines = $this->cartService->getCartLines();
        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        $reason = $coupon->invalidReason($subtotal, auth()->id(), $coupon->eligibleSubtotal($lines));

        if ($reason !== null) {
            throw new Exception($reason);
        }

        session()->put(self::SESSION_KEY, $coupon->code);

        return $this->getSummary();
    }

    public function remove(): array
    {
        session()->forget(self::SESSION_KEY);

        return $this->getSummary();
    }

    /**
     * Subtotal, discount and total of the current cart, with the coupon if it still qualifies.
     *
     * @return array{cart_count: int, subtotal: float, discount: float, total: float, coupon: array{code: string, label: string}|null, coupon_message: string|null}
     */
    public function getSummary(): array
    {
        $lines = $this->cartService->getCartLines();
        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        $discount = 0.0;
        $couponData = null;
        $message = null;

        $code = session(self::SESSION_KEY);

        if ($code) {
            $coupon = Coupon::with(['categories:id,name', 'brands:id,name'])->where('code', $code)->first();
            $eligible = $coupon?->eligibleSubtotal($lines);
            $reason = $coupon ? $coupon->invalidReason($subtotal, auth()->id(), $eligible) : 'This coupon is no longer available.';

            if ($reason === null) {
                // Restricted coupons only discount the products they cover.
                $discount = $coupon->calculateDiscount($coupon->hasRestrictions() ? $eligible : $subtotal);
                $couponData = [
                    'code' => $coupon->code,
                    'label' => $coupon->label() . ($coupon->hasRestrictions() ? ' on ' . $coupon->restrictionLabel() : ''),
                ];
            } else {
                session()->forget(self::SESSION_KEY);
                $message = "Coupon {$code} was removed: {$reason}";
            }
        }

        return [
            'cart_count' => $this->cartService->getCartCount(),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => round(max(0, $subtotal - $discount), 2),
            'coupon' => $couponData,
            'coupon_message' => $message,
        ];
    }

}
