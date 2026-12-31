@extends('frontend.layouts.app')

@section('title', 'Cart | ' . config('app.name', 'E-Commerce'))

@section('content')
    @php
        use App\Models\Product;
        use App\Models\ProductVariant;
        use Illuminate\Support\Facades\Auth;
        use Illuminate\Support\Str;

        $resolveImageUrl = static function (?string $path): ?string {
            if (blank($path)) {
                return null;
            }

            if (Str::startsWith($path, ['http://', 'https://', '/'])) {
                return $path;
            }

            return asset('storage/' . ltrim($path, '/'));
        };

        $guestProducts = collect();
        $guestVariants = collect();
        if (! Auth::check() && $cartItems->isNotEmpty()) {
            $productIds = $cartItems->pluck('product_id')->filter()->unique()->values();
            $variantIds = $cartItems->pluck('variant_id')->filter()->unique()->values();
            $guestProducts = Product::whereIn('id', $productIds)->get()->keyBy('id');
            if ($variantIds->isNotEmpty()) {
                $guestVariants = ProductVariant::whereIn('id', $variantIds)->get()->keyBy('id');
            }
        }
    @endphp

    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Cart</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ url('/') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Cart</li>
            </ul>
            @if ($cartCount > 0)
                <p class="text-xs text-gray-200 mt-2">{{ $cartCount }} {{ Str::plural('item', $cartCount) }} in your cart</p>
            @endif
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">
            @if (session('error'))
                <div class="mb-6 px-4 py-3 rounded bg-red-100 text-red-800">{{ session('error') }}</div>
            @endif

                <div id="empty-cart" class="text-center py-10 {{ $cartItems->isEmpty() ? '' : 'hidden' }}">
                    <h2 class="text-2xl font-bold mb-4">There are no more items in your cart</h2>
                    <img src="{{ asset('assets/images/cart.png') }}" alt="Empty Cart" class="mx-auto mb-6 max-w-xs">
                    <p class="text-gray-500 mb-6">No item found in your cart</p>
                    <a href="{{ url('/') }}" class="inline-block bg-primary text-white px-6 py-2 rounded hover:bg-blue-600 transition">Continue Browsing</a>
                </div>
            @if ($cartItems->isNotEmpty())
                <div id="cart-content" class="cart-wrapper">
                    <div class="overflow-x-auto mb-8">
                        <table class="w-full cart-table">
                            <thead class="bg-gray-100 border-b">
                                <tr>
                                    <th class="py-4 px-4 text-left font-bold text-gray-700">Image</th>
                                    <th class="py-4 px-4 text-left font-bold text-gray-700">Product Information</th>
                                    <th class="py-4 px-4 text-left font-bold text-gray-700">Quantity</th>
                                    <th class="py-4 px-4 text-left font-bold text-gray-700">Total Price</th>
                                    <th class="py-4 px-4 text-left font-bold text-gray-700">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($cartItems as $itemKey => $item)
                                    @php
                                        if (Auth::check()) {
                                            $product = $item->product;
                                            $variant = $item->variant;
                                            $quantity = (int) $item->quantity;
                                            $itemKey = $item->id;
                                        } else {
                                            $product = $guestProducts->get((int) ($item['product_id'] ?? 0));
                                            $variant = ! empty($item['variant_id'])
                                                ? $guestVariants->get((int) $item['variant_id'])
                                                : null;
                                            $quantity = (int) ($item['quantity'] ?? 0);
                                        }
                                    @endphp
                                    @continue(! $product || $quantity <= 0)
                                    @php
                                        $originalPrice = (float) $product->price;
                                        $unitPrice = app(\App\Services\Frontend\CartService::class)->resolveUnitPrice($product, $variant);
                                        $hasDiscount = ! $variant && $unitPrice < $originalPrice;

                                        $rowTotal = round($unitPrice * $quantity, 2);
                                        $imageUrl = $resolveImageUrl($product->image);
                                    @endphp
                                    <tr data-cart-row data-item-key="{{ $itemKey }}">
                                        <td class="py-4 px-4 product-thumb" data-label="Image">
                                            <a href="{{ route('product.detail', $product->slug) }}">
                                                @if ($imageUrl)
                                                    <img src="{{ $imageUrl }}" class="w-20 h-20 object-cover rounded" alt="{{ $product->name }}">
                                                @else
                                                    <div class="w-20 h-20 bg-gray-100 rounded flex items-center justify-center text-gray-400">
                                                        <i class="fa-regular fa-image text-xl"></i>
                                                    </div>
                                                @endif
                                            </a>
                                        </td>
                                        <td class="py-4 px-4" data-label="Product">
                                            <h6 class="font-bold text-gray-800">
                                                <a href="{{ route('product.detail', $product->slug) }}" class="hover:text-primary">{{ $product->name }}</a>
                                            </h6>
                                            <div class="text-sm mt-1">
                                                @if ($hasDiscount)
                                                    <span class="line-through text-gray-400 mr-2">${{ number_format($originalPrice, 2) }}</span>
                                                @endif
                                                <span class="text-primary font-bold">${{ number_format($unitPrice, 2) }}</span>
                                            </div>
                                            @if ($variant || filled($product->color))
                                                <div class="text-xs text-gray-500 mt-1">
                                                    @if ($variant)
                                                        <p>Size: {{ $variant->size }}</p>
                                                    @endif
                                                    @if (filled($product->color))
                                                        <p>Color: {{ $product->color }}</p>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-4 px-4" data-label="Quantity">
                                            <div class="flex border rounded w-max">
                                                <button type="button" class="px-3 py-1 hover:bg-gray-100" data-cart-qty-btn data-delta="-1" aria-label="Decrease quantity">-</button>
                                                <input type="number" value="{{ $quantity }}" data-cart-qty class="w-12 text-center focus:outline-none" readonly>
                                                <button type="button" class="px-3 py-1 hover:bg-gray-100" data-cart-qty-btn data-delta="1" aria-label="Increase quantity">+</button>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4 font-bold text-primary" data-label="Total" data-item-total>${{ number_format($rowTotal, 2) }}</td>
                                        <td class="py-4 px-4" data-label="Action">
                                            <button type="button" data-cart-remove class="text-gray-400 hover:text-red-500 transition" aria-label="Remove item"><i class="fa-solid fa-trash-can text-xl"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div id="cart-message" class="hidden mb-6 px-4 py-3 rounded text-sm" role="status" aria-live="polite"></div>

                    <div class="flex flex-col sm:flex-row justify-between items-center mb-12 gap-4">
                        <a href="{{ url('/') }}" class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full sm:w-auto text-center">Continue Shopping</a>
                        <div class="flex gap-4 w-full sm:w-auto">
                            <button type="button" id="clear-cart-btn" class="border border-gray-800 text-gray-800 px-6 py-3 rounded hover:bg-sky-800 hover:text-white transition w-full sm:w-auto text-center">Clear Cart</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                        @php
                            $shippingAmount = (float) $summary['total'];
                            $shippingService = app(\App\Services\Frontend\ShippingService::class);
                            $freeThreshold = $shippingService->freeThreshold();
                        @endphp
                        <div id="shipping-box" class="bg-gray-50 p-6 rounded border" data-free-threshold="{{ $freeThreshold }}">
                            <h4 class="font-bold text-lg mb-2">Shipping Options</h4>
                            <p class="text-sm text-gray-500 mb-4">You will choose one at checkout.</p>

                            @if ($freeThreshold)
                                @php $remaining = max(0, $freeThreshold - $shippingAmount); @endphp
                                <div class="mb-4">
                                    <p id="free-shipping-text" class="text-sm {{ $remaining > 0 ? 'text-gray-700' : 'text-green-700 font-medium' }}">
                                        @if ($remaining > 0)
                                            Add <strong>${{ number_format($remaining, 2) }}</strong> more to get free standard delivery.
                                        @else
                                            <i class="fa-solid fa-circle-check"></i> Your order qualifies for free standard delivery.
                                        @endif
                                    </p>
                                    <div class="w-full bg-gray-200 rounded-full h-2 mt-2" aria-hidden="true">
                                        <div id="free-shipping-bar" class="bg-green-500 h-2 rounded-full transition-all" style="width: {{ min(100, round($shippingAmount / $freeThreshold * 100)) }}%"></div>
                                    </div>
                                </div>
                            @endif

                            <ul class="space-y-3">
                                @foreach ($shippingService->methods() as $method)
                                    @php $isFree = $method->costFor($shippingAmount) <= 0; @endphp
                                    <li class="flex justify-between gap-3 text-sm" data-shipping-method data-cost="{{ $method->cost }}" data-free-over="{{ $method->free_over }}" data-tiers="{{ json_encode($method->tiers()) }}">
                                        <span>
                                            <span class="font-medium block">{{ $method->name }}</span>
                                            @if (filled($method->description))
                                                <span class="text-gray-500 text-xs">{{ $method->description }}</span>
                                            @endif
                                            @if ($method->countries)
                                                <span class="text-gray-500 text-xs block">Ships to: {{ implode(', ', $method->countries) }}</span>
                                            @endif
                                            @if ($method->tiers())
                                                <span class="text-gray-500 text-xs block">{{ $method->tiersSummary() }}</span>
                                            @endif
                                            @if ($method->min_order)
                                                <span class="text-gray-500 text-xs block">For orders from ${{ number_format($method->min_order, 2) }}</span>
                                            @endif
                                        </span>
                                        <span class="font-bold whitespace-nowrap {{ $isFree ? 'text-green-700' : '' }}" data-shipping-cost>{{ $isFree ? 'Free' : '$' . number_format($method->costFor($shippingAmount), 2) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="bg-gray-50 p-6 rounded border">
                            <h4 class="font-bold text-lg mb-2">Coupon Code</h4>
                            <p class="text-sm text-gray-500 mb-4">Enter your coupon code if you have one.</p>
                            <form id="coupon-form" class="space-y-4 {{ $summary['coupon'] ? 'hidden' : '' }}">
                                <input type="text" name="code" id="coupon-code" maxlength="50" placeholder="Enter coupon code..." class="w-full border p-3 rounded focus:outline-none focus:border-primary uppercase">
                                <button type="submit" class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition w-full">Apply Coupon</button>
                            </form>
                            <div id="coupon-applied" class="{{ $summary['coupon'] ? '' : 'hidden' }} flex items-center justify-between bg-green-50 border border-green-200 rounded p-3">
                                <div>
                                    <p class="font-bold text-green-800" data-coupon-code>{{ $summary['coupon']['code'] ?? '' }}</p>
                                    <p class="text-xs text-green-700" data-coupon-label>{{ $summary['coupon']['label'] ?? '' }}</p>
                                </div>
                                <button type="button" id="remove-coupon-btn" class="text-sm text-red-500 hover:underline">Remove</button>
                            </div>
                            <p id="coupon-feedback" class="text-sm mt-3 {{ $summary['coupon_message'] ? 'text-red-600' : 'hidden' }}">{{ $summary['coupon_message'] }}</p>
                        </div>

                        <div class="bg-gray-50 p-6 rounded border">
                            <h4 class="font-bold text-lg mb-4">Cart Totals</h4>
                            <div class="space-y-4 mb-6">
                                <div class="flex justify-between border-b pb-2">
                                    <span class="font-medium">Subtotal (<span data-cart-items-label>{{ $cartCount }} {{ Str::plural('item', $cartCount) }}</span>)</span>
                                    <span class="font-bold" data-cart-subtotal>${{ number_format($cartTotal, 2) }}</span>
                                </div>
                                <div id="discount-row" class="flex justify-between border-b pb-2 text-green-700 {{ $summary['discount'] > 0 ? '' : 'hidden' }}">
                                    <span class="font-medium">Discount (<span data-coupon-code>{{ $summary['coupon']['code'] ?? '' }}</span>)</span>
                                    <span class="font-bold" data-cart-discount>-${{ number_format($summary['discount'], 2) }}</span>
                                </div>
                                <div class="flex justify-between items-start border-b pb-2">
                                    <span class="font-medium pt-1">Shipping</span>
                                    <span class="text-sm text-gray-500 pt-1">Calculated at checkout</span>
                                </div>
                                <div class="flex justify-between pt-2">
                                    <span class="font-bold text-lg">Total</span>
                                    <span class="font-bold text-lg text-primary" data-cart-total>${{ number_format($summary['total'], 2) }}</span>
                                </div>
                            </div>
                            <a href="{{ route('checkout.index') }}" id="proceed-checkout" class="block bg-sky-800 text-white text-center px-6 py-3 rounded hover:bg-primary transition w-full">Proceed To Checkout</a>
                            @guest
                                <p class="text-xs text-gray-500 text-center mt-2">You'll be asked to sign in first.</p>
                            @endguest
                        </div>
                    </div>

                </div>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        window.cartRoutes = {
            update: @json(route('cart.update')),
            remove: @json(url('/cart')),
            clear: @json(route('cart.clear')),
            coupon: @json(route('cart.coupon.apply')),
        };
    </script>
    <script src="{{ asset('js/frontend/partials/cart.js') }}"></script>
@endpush
