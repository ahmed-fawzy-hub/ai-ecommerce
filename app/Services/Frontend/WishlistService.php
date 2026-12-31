<?php

namespace App\Services\Frontend;

use App\Models\Product;
use App\Models\Wishlist;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * The signed-in customer's wishlist. Registered as a singleton, so the ids are read once per request
 * even when many product cards ask "is this one saved?".
 */
class WishlistService
{
    /** @var array<int, true>|null */
    protected ?array $ids = null;

    public function has(int $productId): bool
    {
        return isset($this->ids()[$productId]);
    }

    public function count(): int
    {
        return count($this->ids());
    }

    /**
     * Add the product when it is not saved yet, remove it when it is.
     *
     * @return array{in_wishlist: bool, count: int}
     *
     * @throws Exception when the product is not available
     */
    public function toggle(int $productId): array
    {
        $userId = Auth::id();
        $existing = Wishlist::where('user_id', $userId)->where('product_id', $productId)->first();

        if ($existing) {
            $existing->delete();
            $inWishlist = false;
        } else {
            if (! Product::active()->whereKey($productId)->exists()) {
                throw new Exception('This product is not available.');
            }

            Wishlist::firstOrCreate(['user_id' => $userId, 'product_id' => $productId]);
            $inWishlist = true;
        }

        $this->ids = null;

        return ['in_wishlist' => $inWishlist, 'count' => $this->count()];
    }

    public function remove(int $productId): int
    {
        Wishlist::where('user_id', Auth::id())->where('product_id', $productId)->delete();
        $this->ids = null;

        return $this->count();
    }

    /**
     * Saved products that are still for sale, newest saved first.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        return Product::active()
            ->select(array_map(fn ($column) => "products.{$column}", HomeService::CARD_COLUMNS))
            ->join('wishlists', 'wishlists.product_id', '=', 'products.id')
            ->where('wishlists.user_id', Auth::id())
            ->with('brand:id,name')
            ->orderByDesc('wishlists.id')
            ->get();
    }

    /** @return array<int, true> */
    protected function ids(): array
    {
        if (! Auth::check()) {
            return [];
        }

        return $this->ids ??= Wishlist::where('user_id', Auth::id())
            ->pluck('product_id')
            ->mapWithKeys(fn ($id) => [(int) $id => true])
            ->all();
    }
}
