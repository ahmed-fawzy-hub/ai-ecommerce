@php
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

    $mainImageUrl = $galleryImages->isNotEmpty()
        ? $resolveImageUrl($galleryImages->first()['path'])
        : null;

    $hasDiscount = $product->sale_price !== null
        && (float) $product->sale_price > 0
        && (float) $product->sale_price < (float) $product->price;

    $effectivePrice = $hasDiscount ? (float) $product->sale_price : (float) $product->price;
    $discountPercent = $hasDiscount && (float) $product->price > 0
        ? (int) round((((float) $product->price - (float) $product->sale_price) / (float) $product->price) * 100)
        : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>{{ $product->meta_title ?: $product->name }} — {{ config('app.name', 'AI E-Commerce') }}</title>
    @if (filled($product->meta_description))
        <meta name="description" content="{{ $product->meta_description }}">
    @endif
    @if (filled($product->meta_keywords))
        <meta name="keywords" content="{{ $product->meta_keywords }}">
    @endif

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --bg: #f8fafc;
            --surface: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --primary: #111827;
            --accent: #2563eb;
            --accent-soft: #eff6ff;
            --success: #16a34a;
            --danger: #dc2626;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 16px 64px;
        }

        .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            font-size: 14px;
            color: var(--muted);
            margin-bottom: 24px;
        }

        .breadcrumb a:hover {
            color: var(--text);
            text-decoration: underline;
        }

        .product-layout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px;
        }

        @media (min-width: 900px) {
            .product-layout {
                grid-template-columns: 1.05fr 1fr;
                padding: 32px;
            }
        }

        .gallery-main {
            aspect-ratio: 1 / 1;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .gallery-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gallery-placeholder {
            color: var(--muted);
            font-size: 14px;
            text-align: center;
            padding: 24px;
        }

        .gallery-thumbs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 12px;
        }

        .thumb-btn {
            width: 72px;
            height: 72px;
            padding: 0;
            border: 2px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
            cursor: pointer;
            transition: border-color 0.15s ease;
        }

        .thumb-btn.is-active,
        .thumb-btn:hover {
            border-color: var(--accent);
        }

        .thumb-btn img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .meta-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            font-size: 13px;
            color: var(--muted);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            background: #f1f5f9;
            color: var(--text);
        }

        .badge-discount {
            background: #fef2f2;
            color: var(--danger);
        }

        .badge-stock {
            background: #f0fdf4;
            color: var(--success);
        }

        .badge-out {
            background: #fef2f2;
            color: var(--danger);
        }

        .product-title {
            font-size: 28px;
            font-weight: 700;
            margin: 0 0 12px;
            line-height: 1.25;
        }

        .price-block {
            display: flex;
            align-items: baseline;
            gap: 12px;
            margin-bottom: 16px;
        }

        .price-current {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
        }

        .price-original {
            font-size: 16px;
            color: var(--muted);
            text-decoration: line-through;
        }

        .short-desc {
            color: #334155;
            margin: 0 0 20px;
        }

        .section-group {
            border-top: 1px solid var(--border);
            padding-top: 18px;
            margin-top: 18px;
        }

        .section-label {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-label span {
            color: var(--muted);
            font-weight: 500;
        }

        .color-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .color-card {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px 6px 6px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            background: #fff;
            font-size: 13px;
            font-weight: 500;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .color-card:hover {
            border-color: var(--accent);
        }

        .color-card.is-active {
            border-color: var(--accent);
            background: var(--accent-soft);
            font-weight: 600;
        }

        .color-thumb {
            width: 32px;
            height: 32px;
            border-radius: 6px;
            object-fit: cover;
            background: #f1f5f9;
            border: 1px solid var(--border);
        }

        .color-dot {
            width: 14px;
            height: 14px;
            border-radius: 999px;
            border: 1px solid rgba(15, 23, 42, 0.2);
            flex-shrink: 0;
        }

        .variant-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .variant-btn {
            padding: 8px 14px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            background: #fff;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .variant-btn:hover {
            border-color: var(--accent);
        }

        .variant-btn.is-active {
            border-color: var(--accent);
            background: var(--accent-soft);
            color: var(--accent);
            font-weight: 600;
        }

        .variant-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .cart-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        .qty-control {
            display: inline-flex;
            align-items: center;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            background: #fff;
            overflow: hidden;
        }

        .qty-btn {
            width: 38px;
            height: 42px;
            border: none;
            background: transparent;
            font-size: 18px;
            font-weight: 600;
            color: var(--text);
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .qty-btn:hover {
            background: #f1f5f9;
        }

        .qty-input {
            width: 54px;
            height: 42px;
            border: none;
            border-left: 1px solid var(--border);
            border-right: 1px solid var(--border);
            text-align: center;
            font-size: 15px;
            font-weight: 600;
            color: var(--text);
            outline: none;
        }

        .qty-input::-webkit-outer-spin-button,
        .qty-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        .add-to-cart-btn {
            flex: 1;
            min-width: 180px;
            height: 44px;
            padding: 0 24px;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }

        .add-to-cart-btn:hover:not(:disabled) {
            background: var(--accent);
        }

        .add-to-cart-btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }

        .cart-feedback {
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            display: none;
        }

        .cart-feedback.is-success {
            display: block;
            background: #f0fdf4;
            color: var(--success);
            border: 1px solid #bbf7d0;
        }

        .cart-feedback.is-error {
            display: block;
            background: #fef2f2;
            color: var(--danger);
            border: 1px solid #fecaca;
        }

        .view-cart-link {
            display: none;
            margin-top: 10px;
            padding: 10px 18px;
            border-radius: 10px;
            border: 1px solid var(--primary);
            color: var(--primary);
            font-size: 14px;
            font-weight: 600;
            text-align: center;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .view-cart-link.is-visible {
            display: inline-block;
        }

        .view-cart-link:hover {
            background: var(--primary);
            color: #fff;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 10px;
            font-size: 13px;
            color: var(--muted);
        }

        .info-grid strong {
            color: var(--text);
        }

        .details-card {
            margin-top: 28px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 24px 32px;
        }

        .key-features { list-style: none; padding: 0; margin: 0 0 18px; display: grid; gap: 6px; }
        .key-features li { font-size: 14px; color: #334155; display: flex; gap: 8px; align-items: baseline; }
        .key-features i { color: #16a34a; font-size: 12px; }
        .faq-item { border-bottom: 1px solid var(--border); padding: 12px 0; }
        .faq-item:last-child { border-bottom: 0; }
        .faq-item summary { cursor: pointer; font-weight: 600; font-size: 15px; list-style: none; display: flex; justify-content: space-between; gap: 12px; }
        .faq-item summary::-webkit-details-marker { display: none; }
        .faq-item summary::after { content: '+'; color: var(--muted); font-size: 18px; line-height: 1; }
        .faq-item[open] summary::after { content: '−'; }
        .faq-item p { margin: 10px 0 0; color: #475569; font-size: 14px; line-height: 1.6; }

        .details-card h2 {
            font-size: 18px;
            margin: 0 0 12px;
        }

        .attr-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .attr-table th,
        .attr-table td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            font-size: 14px;
        }

        .attr-table th {
            width: 220px;
            color: var(--muted);
            font-weight: 500;
        }

        .related-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
            margin-top: 16px;
        }

        .related-card {
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .related-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }

        .related-thumb {
            aspect-ratio: 1 / 1;
            background: #f1f5f9;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .related-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .related-body {
            padding: 12px 14px;
        }

        .related-name {
            font-weight: 600;
            font-size: 15px;
            margin-bottom: 4px;
        }

        .related-price {
            font-size: 14px;
            font-weight: 600;
            color: var(--primary);
        }
        .zoomContainer {
            z-index: 999;
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="{{ url('/') }}">Home</a>
            <span>/</span>
            @if ($product->category)
                <span>{{ $product->category->name }}</span>
                <span>/</span>
            @endif
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-layout">
            {{-- Gallery --}}
            <div>
                <div class="gallery-main">
                    @if ($mainImageUrl)
                        <img id="main-product-image" src="{{ $mainImageUrl }}"
                        data-zoom-image="{{ $mainImageUrl }}"
                        alt="{{ $product->name }}">
                    @else
                        <div class="gallery-placeholder">No product image available</div>
                    @endif
                </div>

                @if ($galleryImages->count() > 1)
                    <div class="gallery-thumbs">
                        @foreach ($galleryImages as $index => $galleryImage)
                            @php $thumbUrl = $resolveImageUrl($galleryImage['path']); @endphp
                            @if ($thumbUrl)
                                <button
                                    type="button"
                                    class="thumb-btn {{ $index === 0 ? 'is-active' : '' }}"
                                    data-image-src="{{ $thumbUrl }}"
                                    data-zoom-image="{{ $thumbUrl }}"
                                    data-image-alt="{{ $galleryImage['alt'] }}"
                                >
                                    <img src="{{ $thumbUrl }}" alt="{{ $galleryImage['alt'] }}">
                                </button>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Product Summary --}}
            <div>
                <div class="meta-row">
                    @if ($product->brand)
                        <span class="badge">{{ $product->brand->name }}</span>
                    @endif
                    @if ($product->category)
                        <span class="badge">{{ $product->category->name }}</span>
                    @endif
                    <span id="stock-badge" class="badge {{ $product->stock > 0 ? 'badge-stock' : 'badge-out' }}">
                        {{ $product->stock > 0 ? "In Stock ({$product->stock})" : 'Out of Stock' }}
                    </span>
                </div>

                <h1 class="product-title">{{ $product->name }}</h1>

                <div class="price-block">
                    <span id="product-price" class="price-current">${{ number_format($effectivePrice, 2) }}</span>
                    @if ($hasDiscount)
                        <span id="product-original-price" class="price-original">${{ number_format((float) $product->price, 2) }}</span>
                        <span class="badge badge-discount">-{{ $discountPercent }}%</span>
                    @endif
                </div>

                @if (filled($product->short_description))
                    <p class="short-desc">{{ $product->short_description }}</p>
                @endif

                @if (! empty($product->key_features))
                    <ul class="key-features" aria-label="Key features">
                        @foreach ($product->key_features as $feature)
                            @if (filled($feature))
                                <li><i class="fa-solid fa-check"></i> {{ $feature }}</li>
                            @endif
                        @endforeach
                    </ul>
                @endif

                <div class="info-grid">
                    <div>SKU: <strong id="product-sku">{{ $product->sku }}</strong></div>
                    @if (filled($product->product_family))
                        <div>Family: <strong>{{ $product->product_family }}</strong></div>
                    @endif
                    <div>Views: <strong>{{ $product->views }}</strong></div>
                </div>

                {{-- Color Variations (Linked by product_family) --}}
                @if ($colorVariations->isNotEmpty())
                    <div class="section-group" data-testid="color-variations">
                        <div class="section-label">
                            Color:
                            <span>{{ $product->color ?: 'Select color' }}</span>
                        </div>
                        <div class="color-list">
                            @foreach ($colorVariations as $colorVariant)
                                @php
                                    $isCurrent = $colorVariant->id === $product->id;
                                    $variantThumb = $resolveImageUrl($colorVariant->image);
                                @endphp
                                <a
                                    href="{{ route('product.detail', $colorVariant->slug) }}"
                                    class="color-card {{ $isCurrent ? 'is-active' : '' }}"
                                    title="{{ $colorVariant->name }} ({{ $colorVariant->color }})"
                                    @if ($isCurrent) aria-current="page" @endif
                                >
                                    @if ($variantThumb)
                                        <img class="color-thumb" src="{{ $variantThumb }}" alt="{{ $colorVariant->color ?: $colorVariant->name }}">
                                    @else
                                        <span class="color-dot" style="background-color: {{ e(strtolower((string) $colorVariant->color)) }};"></span>
                                    @endif
                                    <span>{{ $colorVariant->color ?: $colorVariant->name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @elseif (filled($product->color))
                    <div class="section-group">
                        <div class="section-label">
                            Color: <span>{{ $product->color }}</span>
                        </div>
                    </div>
                @endif

                {{-- Size / Variant Options --}}
                @if ($product->variants->isNotEmpty())
                    <div class="section-group" data-testid="size-variants">
                        <div class="section-label">
                            Size / Variant:
                            <span id="selected-variant-label">Select an option</span>
                        </div>
                        <div class="variant-list">
                            @foreach ($product->variants as $variant)
                                <button
                                    type="button"
                                    class="variant-btn"
                                    data-variant-id="{{ $variant->id }}"
                                    data-variant-size="{{ $variant->size }}"
                                    data-variant-sku="{{ $variant->sku }}"
                                    data-variant-price="{{ number_format((float) $variant->price, 2) }}"
                                    data-variant-stock="{{ $variant->stock }}"
                                    @disabled($variant->stock <= 0)
                                >
                                    {{ $variant->size }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Add To Cart Form --}}
                @php
                    $hasVariants = $product->variants->isNotEmpty();
                    $hasAvailableStock = $hasVariants
                        ? $product->variants->where('stock', '>', 0)->isNotEmpty()
                        : $product->stock > 0;
                @endphp
                <div class="section-group">
                    <form id="add-to-cart-form" action="{{ route('cart.add') }}" method="POST">
                        @csrf
                        <input type="hidden" name="product_id" id="cart-product-id" value="{{ $product->id }}">
                        <input type="hidden" name="variant_id" id="cart-variant-id" value="">

                        <div class="cart-actions">
                            <div class="qty-control">
                                <button type="button" class="qty-btn" id="qty-decrease" aria-label="Decrease quantity">&minus;</button>
                                <input
                                    type="number"
                                    name="quantity"
                                    id="cart-quantity"
                                    class="qty-input"
                                    value="1"
                                    min="1"
                                    @if (! $hasVariants && $product->stock > 0) max="{{ $product->stock }}" @endif
                                >
                                <button type="button" class="qty-btn" id="qty-increase" aria-label="Increase quantity">+</button>
                            </div>

                            <button
                                type="submit"
                                id="add-to-cart-btn"
                                class="add-to-cart-btn"
                                @disabled(! $hasAvailableStock)
                            >
                                {{ $hasAvailableStock ? 'Add to Cart' : 'Out of Stock' }}
                            </button>
                        </div>

                        @php $inWishlist = app(\App\Services\Frontend\WishlistService::class)->has($product->id); @endphp
                        <button type="button"
                                id="wishlist-btn"
                                data-wishlist-toggle
                                data-product-id="{{ $product->id }}"
                                aria-pressed="{{ $inWishlist ? 'true' : 'false' }}"
                                title="{{ $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' }}"
                                style="margin-top: 12px; display: inline-flex; align-items: center; gap: 8px; background: none; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px 16px; cursor: pointer; color: #334155; font-size: 14px;">
                            <i class="{{ $inWishlist ? 'fa-solid' : 'fa-regular' }} fa-heart" @if ($inWishlist) style="color:#dc2626" @endif></i>
                            <span>Wishlist</span>
                        </button>

                        <div id="cart-feedback" class="cart-feedback" role="status" aria-live="polite"></div>
                        <a id="view-cart-link" href="{{ route('cart.index') }}" class="view-cart-link">View Cart</a>
                    </form>
                </div>
            </div>
        </div>

        {{-- Full Description & Attributes --}}
        @php $aiSpecs = array_filter((array) ($product->specifications ?? []), fn ($value, $name) => filled($name) && filled($value), ARRAY_FILTER_USE_BOTH); @endphp
        @if (filled($product->description) || $product->attributeValues->isNotEmpty() || $aiSpecs)
            <div class="details-card">
                @if (filled($product->description))
                    <h2>Description</h2>
                    <p style="margin: 0 0 20px; color: #334155; white-space: pre-line;">{{ $product->description }}</p>
                @endif

                @if ($product->attributeValues->isNotEmpty() || $aiSpecs)
                    <h2>Specifications</h2>
                    <table class="attr-table" id="product-specifications">
                        <tbody>
                            @foreach ($product->attributeValues as $attributeValue)
                                <tr>
                                    <th>{{ $attributeValue->attribute?->name ?? 'Attribute' }}</th>
                                    <td>{{ $attributeValue->value }}</td>
                                </tr>
                            @endforeach
                            @foreach ($aiSpecs as $specName => $specValue)
                                <tr>
                                    <th>{{ $specName }}</th>
                                    <td>{{ $specValue }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        @endif

        {{-- FAQs --}}
        @php $faqs = collect($product->faqs ?? [])->filter(fn ($faq) => filled($faq['question'] ?? null) && filled($faq['answer'] ?? null)); @endphp
        @if ($faqs->isNotEmpty())
            <div class="details-card" id="product-faqs">
                <h2>Frequently Asked Questions</h2>
                @foreach ($faqs as $faq)
                    <details class="faq-item" @if ($loop->first) open @endif>
                        <summary>{{ $faq['question'] }}</summary>
                        <p>{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
            <script type="application/ld+json">
                {!! json_encode([
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqs->map(fn ($faq) => ['@type' => 'Question', 'name' => $faq['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']]])->values(),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}
            </script>
        @endif

        {{-- Related Products --}}
        @if ($relatedProducts->isNotEmpty())
            <div class="details-card">
                <h2>Related Products</h2>
                <div class="related-grid">
                    @foreach ($relatedProducts as $related)
                        @php
                            $relatedImg = $resolveImageUrl($related->image);
                            $relatedPrice = ($related->sale_price !== null && (float) $related->sale_price > 0 && (float) $related->sale_price < (float) $related->price)
                                ? (float) $related->sale_price
                                : (float) $related->price;
                        @endphp
                        <a href="{{ route('product.detail', $related->slug) }}" class="related-card">
                            <div class="related-thumb">
                                @if ($relatedImg)
                                    <img src="{{ $relatedImg }}" alt="{{ $related->name }}">
                                @else
                                    <span style="font-size: 12px; color: var(--muted);">No image</span>
                                @endif
                            </div>
                            <div class="related-body">
                                <div class="related-name">{{ $related->name }}</div>
                                <div class="related-price">${{ number_format($relatedPrice, 2) }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="{{ asset('js/frontend/jquery.elevatezoom.js') }}"></script>
    <script>
        function initProductZoom() {
            if (!window.jQuery || !jQuery.fn.elevateZoom) {
                return;
            }

            const $mainImage = jQuery('#main-product-image');
            if (!$mainImage.length) {
                return;
            }

            jQuery('.zoomContainer').remove();
            $mainImage.removeData('elevateZoom');
            $mainImage.removeData('zoomImage');

            const isCompactViewport = window.innerWidth < 900;

            $mainImage.elevateZoom({
                zoomType: isCompactViewport ? 'inner' : 'window',
                cursor: 'crosshair',
                zoomWindowWidth: 400,
                zoomWindowHeight: 400,
                zoomWindowFadeIn: 200,
                zoomWindowFadeOut: 200,
                lensFadeIn: 200,
                lensFadeOut: 200,
                borderSize: 1,
                borderColour: '#e2e8f0',
                responsive: true,
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            initProductZoom();

            const mainImg = document.getElementById('main-product-image');
            document.querySelectorAll('.thumb-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const newSrc = btn.dataset.imageSrc;
                    const newZoomSrc = btn.dataset.zoomImage || newSrc;

                    if (mainImg && newSrc) {
                        mainImg.src = newSrc;
                        mainImg.alt = btn.dataset.imageAlt || mainImg.alt;
                        mainImg.dataset.zoomImage = newZoomSrc;

                        if (window.jQuery) {
                            jQuery(mainImg)
                                .attr('data-zoom-image', newZoomSrc)
                                .removeData('zoomImage');
                        }

                        initProductZoom();
                    }
                    document.querySelectorAll('.thumb-btn').forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');
                });
            });

            const priceEl = document.getElementById('product-price');
            const originalPriceEl = document.getElementById('product-original-price');
            const skuEl = document.getElementById('product-sku');
            const stockBadge = document.getElementById('stock-badge');
            const variantLabel = document.getElementById('selected-variant-label');
            const variantIdInput = document.getElementById('cart-variant-id');
            const qtyInput = document.getElementById('cart-quantity');
            const qtyDecreaseBtn = document.getElementById('qty-decrease');
            const qtyIncreaseBtn = document.getElementById('qty-increase');
            const addToCartForm = document.getElementById('add-to-cart-form');
            const addToCartBtn = document.getElementById('add-to-cart-btn');
            const cartFeedback = document.getElementById('cart-feedback');
            const viewCartLink = document.getElementById('view-cart-link');
            const hasVariants = document.querySelectorAll('.variant-btn').length > 0;

            function showCartFeedback(message, isSuccess) {
                if (!cartFeedback) {
                    return;
                }
                cartFeedback.textContent = message;
                cartFeedback.classList.toggle('is-success', isSuccess);
                cartFeedback.classList.toggle('is-error', !isSuccess);
            }

            document.querySelectorAll('.variant-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.variant-btn').forEach((b) => b.classList.remove('is-active'));
                    btn.classList.add('is-active');

                    if (variantIdInput && btn.dataset.variantId) {
                        variantIdInput.value = btn.dataset.variantId;
                    }
                    if (priceEl && btn.dataset.variantPrice) {
                        priceEl.textContent = `$${btn.dataset.variantPrice}`;
                    }
                    if (originalPriceEl) {
                        originalPriceEl.style.display = 'none';
                    }
                    if (skuEl && btn.dataset.variantSku) {
                        skuEl.textContent = btn.dataset.variantSku;
                    }
                    if (variantLabel && btn.dataset.variantSize) {
                        variantLabel.textContent = btn.dataset.variantSize;
                    }
                    if (btn.dataset.variantStock !== undefined) {
                        const stock = parseInt(btn.dataset.variantStock, 10);
                        if (stockBadge) {
                            stockBadge.textContent = stock > 0 ? `In Stock (${stock})` : 'Out of Stock';
                            stockBadge.classList.toggle('badge-stock', stock > 0);
                            stockBadge.classList.toggle('badge-out', stock <= 0);
                        }
                        if (qtyInput) {
                            if (stock > 0) {
                                qtyInput.max = String(stock);
                                if (parseInt(qtyInput.value, 10) > stock) {
                                    qtyInput.value = String(stock);
                                }
                            } else {
                                qtyInput.removeAttribute('max');
                            }
                        }
                        if (addToCartBtn) {
                            addToCartBtn.disabled = stock <= 0;
                            addToCartBtn.textContent = stock > 0 ? 'Add to Cart' : 'Out of Stock';
                        }
                    }
                });
            });

            if (qtyDecreaseBtn && qtyInput) {
                qtyDecreaseBtn.addEventListener('click', () => {
                    const current = parseInt(qtyInput.value, 10) || 1;
                    if (current > 1) {
                        qtyInput.value = String(current - 1);
                    }
                });
            }

            if (qtyIncreaseBtn && qtyInput) {
                qtyIncreaseBtn.addEventListener('click', () => {
                    const current = parseInt(qtyInput.value, 10) || 1;
                    const max = qtyInput.max ? parseInt(qtyInput.max, 10) : Infinity;
                    if (current < max) {
                        qtyInput.value = String(current + 1);
                    }
                });
            }

            if (addToCartForm) {
                addToCartForm.addEventListener('submit', async (event) => {
                    event.preventDefault();

                    if (hasVariants && (!variantIdInput || !variantIdInput.value)) {
                        showCartFeedback('Please select a size/variant before adding to cart.', false);
                        return;
                    }

                    const quantity = parseInt(qtyInput ? qtyInput.value : '1', 10);
                    if (!quantity || quantity < 1) {
                        showCartFeedback('Please enter a valid quantity.', false);
                        return;
                    }

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const originalText = addToCartBtn ? addToCartBtn.textContent : 'Add to Cart';

                    if (addToCartBtn) {
                        addToCartBtn.disabled = true;
                        addToCartBtn.textContent = 'Adding...';
                    }

                    try {
                        const response = await fetch(addToCartForm.action, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                product_id: document.getElementById('cart-product-id')?.value,
                                variant_id: variantIdInput && variantIdInput.value ? variantIdInput.value : null,
                                quantity: quantity,
                            }),
                        });

                        const data = await response.json();

                        if (response.ok && data.status) {
                            showCartFeedback(data.message || 'Product added to cart successfully.', true);
                            if (viewCartLink) {
                                viewCartLink.classList.add('is-visible');
                                if (typeof data.cart_count !== 'undefined') {
                                    viewCartLink.textContent = `View Cart (${data.cart_count})`;
                                }
                            }
                            if (typeof data.cart_count !== 'undefined') {
                                document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                                    badge.textContent = data.cart_count;
                                });
                            }
                        } else {
                            const firstValidationError = data.errors
                                ? Object.values(data.errors).flat()[0]
                                : null;
                            showCartFeedback(firstValidationError || data.message || 'Unable to add product to cart.', false);
                        }
                    } catch (error) {
                        showCartFeedback('Something went wrong. Please try again.', false);
                    } finally {
                        if (addToCartBtn) {
                            addToCartBtn.disabled = false;
                            addToCartBtn.textContent = originalText;
                        }
                    }
                });
            }
        });
    </script>
    @include('frontend.partials.wishlist-script')
    @include('frontend.partials.chatbot')
</body>
</html>
