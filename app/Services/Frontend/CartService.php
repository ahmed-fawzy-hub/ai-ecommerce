<?php

namespace App\Services\Frontend;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;
use Exception;
use Illuminate\Support\Facades\Auth;

class CartService
{
    /**
     * Add a product (with optional variant) to the cart.
     * Guest users store items in session('cart'); authenticated users store them in cart_items.
     *
     * @param  array{product_id: int|string, variant_id?: int|string|null, quantity: int|string}  $data
     *
     * @throws Exception
     */
    public function add(array $data): void
    {
        $quantity = (int) $data['quantity'];
        $variantId = ! empty($data['variant_id']) ? (int) $data['variant_id'] : null;

        ['product' => $product, 'available_stock' => $availableStock] = $this->resolveProductAndStock(
            (int) $data['product_id'],
            $variantId
        );

        if (Auth::check()) {
            $this->addToDatabase(Auth::id(), $product->id, $variantId, $quantity, $availableStock);

            return;
        }

        $this->addToSession($product->id, $variantId, $quantity, $availableStock);
    }

    /**
     * Resolve an active product and its available stock for the given variant.
     *
     * @return array{product: Product, available_stock: int}
     *
     * @throws Exception
     */
    protected function resolveProductAndStock(int $productId, ?int $variantId): array
    {
        $product = Product::active()
            ->with(['variants' => fn ($query) => $query->where('status', true)])
            ->find($productId);

        if (! $product) {
            throw new Exception('Product not found or is currently unavailable.');
        }

        if ($variantId !== null) {
            /** @var ProductVariant|null $variant */
            $variant = $product->variants->firstWhere('id', $variantId);

            if (! $variant) {
                throw new Exception('Selected product variant is invalid or unavailable.');
            }

            $availableStock = (int) $variant->stock;
        } else {
            if ($product->variants->isNotEmpty()) {
                throw new Exception('Please select a size/variant.');
            }

            $availableStock = (int) $product->stock;
        }

        if ($availableStock <= 0) {
            throw new Exception('This product is currently out of stock.');
        }

        return [
            'product' => $product,
            'available_stock' => $availableStock,
        ];
    }

    /**
     * Store or increment a cart item in the database for an authenticated user.
     *
     * @throws Exception
     */
    protected function addToDatabase(int $userId, int $productId, ?int $variantId, int $quantity, int $availableStock, bool $capToStock = false): void
    {
        $cartItem = CartItem::where('user_id', $userId)
            ->where('product_id', $productId)
            ->where('product_variant_id', $variantId)
            ->first();

        $existingQuantity = $cartItem ? (int) $cartItem->quantity : 0;
        $newQuantity = $existingQuantity + $quantity;

        if ($newQuantity > $availableStock) {
            if (! $capToStock) {
                throw new Exception("Only {$availableStock} item(s) available in stock.");
            }

            $newQuantity = $availableStock;
        }

        if ($cartItem) {
            $cartItem->update(['quantity' => $newQuantity]);

            return;
        }

        CartItem::create([
            'user_id' => $userId,
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'quantity' => $newQuantity,
        ]);
    }

    /**
     * Store or increment a cart item in the session for a guest user.
     *
     * @throws Exception
     */
    protected function addToSession(int $productId, ?int $variantId, int $quantity, int $availableStock): void
    {
        $cart = session()->get('cart', []);
        $cartKey = $productId . '_' . ($variantId ?? '0');

        $existingQuantity = isset($cart[$cartKey]) ? (int) $cart[$cartKey]['quantity'] : 0;
        $newQuantity = $existingQuantity + $quantity;

        if ($newQuantity > $availableStock) {
            throw new Exception("Only {$availableStock} item(s) available in stock.");
        }

        $cart[$cartKey] = [
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => $newQuantity,
        ];

        session()->put('cart', $cart);
    }
    /**
     * Move guest session cart items into the database after login.
     */
    public function moveSessionCartToDatabase(): void
    {
        if (! Auth::check()) {
            return;
        }

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return;
        }

        $userId = Auth::id();

        foreach ($cart as $cartItem) {
            $productId = (int) ($cartItem['product_id'] ?? 0);
            $variantId = ! empty($cartItem['variant_id']) ? (int) $cartItem['variant_id'] : null;
            $quantity = (int) ($cartItem['quantity'] ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            try {
                ['available_stock' => $availableStock] = $this->resolveProductAndStock($productId, $variantId);
                $this->addToDatabase($userId, $productId, $variantId, $quantity, $availableStock, capToStock: true);
            } catch (Exception) {
                continue;
            }
        }

        session()->forget('cart');
    }
    /**
     * Get all cart items for the current user or guest.
     */
    public function getCartItems()
    {
        if (Auth::check()) {
            return CartItem::with(['product', 'variant'])
                ->where('user_id', Auth::id())
                ->get();
        }

        return collect(session('cart', []));
    }

    /**
     * Resolve the unit price of a cart line: variant price, else sale price, else regular price.
     */
    public function resolveUnitPrice(Product $product, ?ProductVariant $variant = null): float
    {
        if ($variant && $variant->price !== null && (float) $variant->price > 0) {
            return (float) $variant->price;
        }

        $salePrice = $product->sale_price !== null ? (float) $product->sale_price : 0.0;

        if ($salePrice > 0 && $salePrice < (float) $product->price) {
            return $salePrice;
        }

        return (float) $product->price;
    }

    /**
     * Calculate the total price of all items in the cart.
     */
    public function getCartTotal(): float
    {
        return round(array_sum(array_column($this->getCartLines(), 'total')), 2);
    }

    /**
     * Each cart line with its product and line total (used for coupons limited to categories or brands).
     *
     * @return array<int, array{product: Product, total: float}>
     */
    public function getCartLines(): array
    {
        $lines = [];

        if (Auth::check()) {
            $items = CartItem::with(['product', 'variant'])->where('user_id', Auth::id())->get();

            foreach ($items as $item) {
                if ($item->product) {
                    $lines[] = ['product' => $item->product, 'total' => round($item->quantity * $this->resolveUnitPrice($item->product, $item->variant), 2)];
                }
            }

            return $lines;
        }

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return [];
        }

        $products = Product::whereIn('id', array_column($cart, 'product_id'))->get()->keyBy('id');
        $variantIds = array_filter(array_column($cart, 'variant_id'));
        $variants = $variantIds ? ProductVariant::whereIn('id', $variantIds)->get()->keyBy('id') : collect();

        foreach ($cart as $item) {
            $product = $products->get((int) $item['product_id']);

            if (! $product) {
                continue;
            }

            $variant = ! empty($item['variant_id']) ? $variants->get((int) $item['variant_id']) : null;
            $lines[] = ['product' => $product, 'total' => round((int) $item['quantity'] * $this->resolveUnitPrice($product, $variant), 2)];
        }

        return $lines;
    }

    public function getCartCount(): int
    {
        if (Auth::check()) {
            return (int) CartItem::where('user_id', Auth::id())->sum('quantity');
        }

        $count = 0;

        foreach (session('cart', []) as $item) {
            $count += (int) $item['quantity'];
        }

        return $count;
    }

    /**
     * Change the quantity of one cart line.
     * $itemKey is the cart_items id for logged-in users, or the session key ("{product}_{variant}") for guests.
     *
     * @return array{cart_count: int, cart_total: float, item_total: float, quantity: int}
     *
     * @throws Exception
     */
    public function updateCartItem(string $itemKey, int $quantity): array
    {
        if ($quantity < 1) {
            throw new Exception('Quantity must be at least 1.');
        }

        if (Auth::check()) {
            $cartItem = CartItem::with(['product', 'variant'])
                ->where('user_id', Auth::id())
                ->find((int) $itemKey);

            if (! $cartItem) {
                throw new Exception('Item not found in cart.');
            }

            ['product' => $product, 'available_stock' => $stock] = $this->resolveProductAndStock(
                $cartItem->product_id,
                $cartItem->product_variant_id
            );

            if ($quantity > $stock) {
                throw new Exception("Only {$stock} item(s) available in stock.");
            }

            $cartItem->update(['quantity' => $quantity]);
            $unitPrice = $this->resolveUnitPrice($product, $cartItem->variant);
        } else {
            $cart = session()->get('cart', []);

            if (! isset($cart[$itemKey])) {
                throw new Exception('Item not found in cart.');
            }

            $variantId = ! empty($cart[$itemKey]['variant_id']) ? (int) $cart[$itemKey]['variant_id'] : null;

            ['product' => $product, 'available_stock' => $stock] = $this->resolveProductAndStock(
                (int) $cart[$itemKey]['product_id'],
                $variantId
            );

            if ($quantity > $stock) {
                throw new Exception("Only {$stock} item(s) available in stock.");
            }

            $cart[$itemKey]['quantity'] = $quantity;
            session()->put('cart', $cart);
            $unitPrice = $this->resolveUnitPrice($product, $variantId ? $product->variants->firstWhere('id', $variantId) : null);
        }

        return [
            'quantity' => $quantity,
            'item_total' => round($unitPrice * $quantity, 2),
            'cart_count' => $this->getCartCount(),
            'cart_total' => $this->getCartTotal(),
        ];
    }

    /**
     * Remove one cart line.
     *
     * @return array{cart_count: int, cart_total: float}
     *
     * @throws Exception
     */
    public function deleteCartItem(string $itemKey): array
    {
        if (Auth::check()) {
            $deleted = CartItem::where('user_id', Auth::id())->whereKey((int) $itemKey)->delete();

            if (! $deleted) {
                throw new Exception('Item not found in cart.');
            }
        } else {
            $cart = session()->get('cart', []);

            if (! isset($cart[$itemKey])) {
                throw new Exception('Item not found in cart.');
            }

            unset($cart[$itemKey]);
            session()->put('cart', $cart);
        }

        return [
            'cart_count' => $this->getCartCount(),
            'cart_total' => $this->getCartTotal(),
        ];
    }

    /**
     * Remove every item from the current cart.
     */
    public function clearCart(): void
    {
        if (Auth::check()) {
            CartItem::where('user_id', Auth::id())->delete();

            return;
        }

        session()->forget('cart');
    }
}
