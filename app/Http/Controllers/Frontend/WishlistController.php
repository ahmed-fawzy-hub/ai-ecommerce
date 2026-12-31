<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\WishlistService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function __construct(
        protected WishlistService $wishlist,
    ) {}

    public function index(): View
    {
        return view('frontend.wishlist.index', ['products' => $this->wishlist->products()]);
    }

    public function toggle(Request $request): JsonResponse
    {
        $validated = $request->validate(['product_id' => ['required', 'integer']]);

        try {
            $result = $this->wishlist->toggle((int) $validated['product_id']);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => true,
            'message' => $result['in_wishlist'] ? 'Added to your wishlist.' : 'Removed from your wishlist.',
        ] + $result);
    }

    public function destroy(int $product): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Removed from your wishlist.',
            'in_wishlist' => false,
            'count' => $this->wishlist->remove($product),
        ]);
    }
}
