<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddToCartRequest;
use App\Services\Frontend\CartService;
use App\Services\Frontend\CouponService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cartService,
        protected CouponService $couponService,
    ) {}

    public function add(AddToCartRequest $request): JsonResponse
    {
        try {
            $this->cartService->add($request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Product added to cart successfully',
                'cart_count' => $this->cartService->getCartCount(),
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function index()
    {
        $cartItems = $this->cartService->getCartItems();
        $summary = $this->couponService->getSummary();
        $cartTotal = $summary['subtotal'];
        $cartCount = $summary['cart_count'];

        return view('frontend.cart.index', compact('cartItems', 'cartTotal', 'cartCount', 'summary'));
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'item_key' => ['required', 'string', 'max:50'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->cartService->updateCartItem($validated['item_key'], (int) $validated['quantity']);

            return response()->json(['status' => true, 'message' => 'Cart updated'] + $result + $this->couponService->getSummary());
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function remove(string $itemKey): JsonResponse
    {
        try {
            $result = $this->cartService->deleteCartItem($itemKey);

            return response()->json(['status' => true, 'message' => 'Item removed from cart'] + $result + $this->couponService->getSummary());
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function clear(): JsonResponse
    {
        $this->cartService->clearCart();
        $this->couponService->remove();

        return response()->json([
            'status' => true,
            'message' => 'Cart cleared',
            'cart_total' => 0,
        ] + $this->couponService->getSummary());
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        try {
            $summary = $this->couponService->apply($validated['code']);

            return response()->json(['status' => true, 'message' => 'Coupon applied: ' . $summary['coupon']['label']] + $summary);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function removeCoupon(): JsonResponse
    {
        return response()->json(['status' => true, 'message' => 'Coupon removed'] + $this->couponService->remove());
    }
}
