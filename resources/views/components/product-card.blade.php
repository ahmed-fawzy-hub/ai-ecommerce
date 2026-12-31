@props(['product'])

@php
    $imageUrl = \App\Support\ImageUrl::make($product->image);
    $price = (float) $product->price;
    $salePrice = $product->sale_price !== null ? (float) $product->sale_price : 0.0;
    $hasDiscount = $salePrice > 0 && $salePrice < $price;
    $finalPrice = $hasDiscount ? $salePrice : $price;
    $discountPercent = $hasDiscount ? (int) round((($price - $salePrice) / $price) * 100) : 0;
    $isNew = $product->created_at && $product->created_at->gt(now()->subDays(14));
    $inWishlist = app(\App\Services\Frontend\WishlistService::class)->has($product->id);
@endphp

<div {{ $attributes->merge(['class' => 'product-card group bg-white border rounded-lg overflow-hidden hover:shadow-lg transition flex flex-col']) }}>
    <a href="{{ route('product.detail', $product->slug) }}" class="relative block aspect-square bg-gray-50 overflow-hidden">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $product->name }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-300">
                <i class="fa-regular fa-image text-4xl"></i>
            </div>
        @endif

        <div class="absolute top-2 left-2 flex flex-col gap-1">
            @if ($hasDiscount)
                <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">-{{ $discountPercent }}%</span>
            @endif
            @if ($isNew)
                <span class="bg-primary text-white text-xs font-bold px-2 py-1 rounded">New</span>
            @endif
        </div>

        @if ((int) $product->stock <= 0)
            <span class="absolute bottom-2 left-2 bg-gray-800 text-white text-xs px-2 py-1 rounded">Out of stock</span>
        @endif

        <button type="button"
                data-wishlist-toggle
                data-product-id="{{ $product->id }}"
                aria-pressed="{{ $inWishlist ? 'true' : 'false' }}"
                title="{{ $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' }}"
                aria-label="Wishlist"
                class="absolute top-2 right-2 w-9 h-9 rounded-full bg-white/90 shadow flex items-center justify-center text-gray-600 hover:text-red-500 transition">
            <i class="{{ $inWishlist ? 'fa-solid' : 'fa-regular' }} fa-heart" @if ($inWishlist) style="color:#dc2626" @endif></i>
        </button>
    </a>

    <div class="p-4 flex flex-col flex-1">
        @if ($product->relationLoaded('brand') && $product->brand)
            <span class="text-xs uppercase tracking-wide text-gray-400 mb-1">{{ $product->brand->name }}</span>
        @endif
        <h3 class="font-semibold text-gray-800 mb-2 line-clamp-2">
            <a href="{{ route('product.detail', $product->slug) }}" class="hover:text-primary">{{ $product->name }}</a>
        </h3>
        <div class="mt-auto flex items-center gap-2">
            <span class="text-primary font-bold">${{ number_format($finalPrice, 2) }}</span>
            @if ($hasDiscount)
                <span class="text-sm text-gray-400 line-through">${{ number_format($price, 2) }}</span>
            @endif
        </div>
        <a href="{{ route('product.detail', $product->slug) }}" class="mt-3 block text-center border border-sky-800 text-sky-800 py-2 rounded hover:bg-sky-800 hover:text-white transition text-sm">
            View Details
        </a>
    </div>
</div>
