{{-- Everything that changes when a filter changes. Sent as HTML in AJAX responses. --}}
@php
    $pageTitle = $category?->name ?? (filled($filters['q']) ? 'Search: ' . $filters['q'] : 'Shop');
    $formAction = $category ? route('category.listing', $category->slug) : route('shop');
    $selected = $filters['selected'];
    $aiSearch = $aiSearch ?? null;

    // Chips for the active filters: [label, group, value] (group "price" clears both price inputs).
    $activeChips = [];
    foreach ($subcategories->whereIn('slug', $selected['category']) as $sub) { $activeChips[] = [$sub->name, 'category', $sub->slug]; }
    foreach ($brands->whereIn('slug', $selected['brand']) as $brand) { $activeChips[] = [$brand->name, 'brand', $brand->slug]; }
    foreach ($sizes as $size) { if (in_array($size['slug'], $selected['size'], true)) { $activeChips[] = ['Size: ' . $size['label'], 'size', $size['slug']]; } }
    foreach ($colors as $color) { if (in_array($color['slug'], $selected['color'], true)) { $activeChips[] = [$color['label'], 'color', $color['slug']]; } }
    foreach ($attributeFilters as $attribute) {
        foreach ($attribute['values'] as $value) {
            if (in_array($value['slug'], $selected['attributes'][$attribute['slug']] ?? [], true)) { $activeChips[] = [$attribute['name'] . ': ' . $value['label'], $attribute['slug'], $value['slug']]; }
        }
    }
    if ($filters['min_price'] !== null || $filters['max_price'] !== null) {
        $activeChips[] = ['Price: ' . ($filters['min_price'] !== null ? '$' . number_format($filters['min_price'], 2) : '$0') . ' – ' . ($filters['max_price'] !== null ? '$' . number_format($filters['max_price'], 2) : 'any'), 'price', ''];
    }

    $checkboxGroup = function (string $title, string $group, array $options, array $checked) {
        return compact('title', 'group', 'options', 'checked');
    };
    $groups = [];
    if ($sizes) { $groups[] = $checkboxGroup('Size', 'size', $sizes, $selected['size']); }
    if ($colors) { $groups[] = $checkboxGroup('Color', 'color', $colors, $selected['color']); }
    foreach ($attributeFilters as $attribute) { $groups[] = $checkboxGroup($attribute['name'], $attribute['slug'], $attribute['values'], $selected['attributes'][$attribute['slug']] ?? []); }
@endphp

<div class="relative bg-sky-700 text-white h-56 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
    <div class="absolute inset-0 bg-black bg-opacity-40"></div>
    <div class="relative z-10 text-center px-4">
        <h1 class="text-4xl font-bold mb-2">{{ $pageTitle }}</h1>
        <ul class="flex flex-wrap justify-center space-x-2 text-sm" aria-label="Breadcrumb">
            <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
            <li>/</li>
            @if ($category)
                <li><a href="{{ route('shop') }}" class="hover:text-primary" data-ajax-link>Shop</a></li>
                @foreach ($breadcrumbs as $crumb)
                    <li>/</li>
                    @if ($loop->last)
                        <li class="text-primary">{{ $crumb->name }}</li>
                    @else
                        <li><a href="{{ route('category.listing', $crumb->slug) }}" class="hover:text-primary" data-ajax-link>{{ $crumb->name }}</a></li>
                    @endif
                @endforeach
            @else
                <li class="text-primary">Shop</li>
            @endif
        </ul>
    </div>
</div>

<section class="py-12">
    <div class="container mx-auto px-4">
        @if ($category?->description)
            <p class="text-gray-600 mb-8 max-w-3xl">{{ $category->description }}</p>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            {{-- Filters sidebar --}}
            <aside class="lg:col-span-1">
                <form id="listing-filters" method="GET" action="{{ $formAction }}" class="space-y-6">
                    <input type="hidden" name="sort" value="{{ $filters['sort'] }}">

                    <div class="bg-gray-50 border rounded p-5">
                        <h4 class="font-bold text-gray-800 mb-3">Search</h4>
                        <div class="flex">
                            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Search products..." class="w-full border p-2 rounded-l focus:outline-none focus:border-primary text-sm">
                            <button type="submit" class="bg-sky-800 text-white px-3 rounded-r" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </div>
                    </div>

                    @if ($subcategories->isNotEmpty())
                        <div class="bg-gray-50 border rounded p-5" data-filter-box="category">
                            <h4 class="font-bold text-gray-800 mb-3">{{ $category ? 'Subcategories' : 'Categories' }}</h4>
                            <ul class="space-y-2 text-sm max-h-60 overflow-y-auto" id="filter-categories">
                                @foreach ($subcategories as $sub)
                                    <li class="flex items-center gap-1">
                                        <label class="flex items-center cursor-pointer flex-1">
                                            <input type="checkbox" name="category[]" value="{{ $sub->slug }}" data-filter="category" class="mr-2" @checked(in_array($sub->slug, $selected['category'], true)) @disabled(! $sub->products_count && ! in_array($sub->slug, $selected['category'], true))>
                                            <span class="flex-1 {{ $sub->products_count ? '' : 'text-gray-400' }}">{{ $sub->name }}</span>
                                            <span class="text-gray-400 text-xs">({{ $sub->products_count }})</span>
                                        </label>
                                        <a href="{{ route('category.listing', $sub->slug) }}" class="text-gray-400 hover:text-primary px-1" data-ajax-link title="Open {{ $sub->name }}" aria-label="Open {{ $sub->name }}"><i class="fa-solid fa-angle-right text-xs"></i></a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($brands->isNotEmpty())
                        <div class="bg-gray-50 border rounded p-5" data-filter-box="brand">
                            <h4 class="font-bold text-gray-800 mb-3">Brands</h4>
                            <div class="space-y-2 text-sm max-h-60 overflow-y-auto">
                                @foreach ($brands as $brand)
                                    <label class="flex items-center cursor-pointer">
                                        <input type="checkbox" name="brand[]" value="{{ $brand->slug }}" data-filter="brand" class="mr-2" @checked(in_array($brand->slug, $selected['brand'], true))>
                                        <span class="flex-1">{{ $brand->name }}</span>
                                        <span class="text-gray-400 text-xs">({{ $brand->products_count }})</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @foreach ($groups as $group)
                        <div class="bg-gray-50 border rounded p-5" data-filter-box="{{ $group['group'] }}">
                            <h4 class="font-bold text-gray-800 mb-3">{{ $group['title'] }}</h4>
                            @if ($group['group'] === 'size')
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($group['options'] as $option)
                                        <label class="cursor-pointer">
                                            <input type="checkbox" name="size[]" value="{{ $option['slug'] }}" data-filter="size" class="peer sr-only" @checked(in_array($option['slug'], $group['checked'], true))>
                                            <span class="inline-block border rounded px-3 py-1 text-sm bg-white peer-checked:bg-sky-800 peer-checked:text-white peer-checked:border-sky-800 peer-focus-visible:ring-2 peer-focus-visible:ring-sky-400" title="{{ $option['count'] }} {{ Str::plural('product', $option['count']) }}">{{ $option['label'] }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <div class="space-y-2 text-sm max-h-60 overflow-y-auto">
                                    @foreach ($group['options'] as $option)
                                        <label class="flex items-center cursor-pointer">
                                            <input type="checkbox" name="{{ $group['group'] }}[]" value="{{ $option['slug'] }}" data-filter="{{ $group['group'] }}" class="mr-2" @checked(in_array($option['slug'], $group['checked'], true))>
                                            @if ($group['group'] === 'color')
                                                <span class="inline-block w-3 h-3 rounded-full border mr-2" style="background: {{ preg_match('/^[a-z ]+$/i', $option['label']) ? strtolower(str_replace(' ', '', $option['label'])) : 'transparent' }}"></span>
                                            @endif
                                            <span class="flex-1">{{ $option['label'] }}</span>
                                            <span class="text-gray-400 text-xs">({{ $option['count'] }})</span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <div class="bg-gray-50 border rounded p-5">
                        <h4 class="font-bold text-gray-800 mb-3">Price</h4>
                        @if ($priceRanges)
                            <div class="space-y-2 text-sm mb-4">
                                @foreach ($priceRanges as $range)
                                    @php $isActive = $filters['min_price'] == $range['min'] && $filters['max_price'] == $range['max'] && $filters['min_price'] !== null; @endphp
                                    <label class="flex items-center cursor-pointer">
                                        <input type="radio" name="price_range" class="mr-2" data-price-range data-min="{{ $range['min'] }}" data-max="{{ $range['max'] }}" @checked($isActive)>
                                        <span class="flex-1">{{ $range['label'] }}</span>
                                        <span class="text-gray-400 text-xs">({{ $range['count'] }})</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] }}" placeholder="Min" class="w-full border p-2 rounded text-sm focus:outline-none focus:border-primary">
                            <span>-</span>
                            <input type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] }}" placeholder="Max" class="w-full border p-2 rounded text-sm focus:outline-none focus:border-primary">
                        </div>
                        <button type="submit" class="mt-3 w-full bg-sky-800 text-white py-2 rounded hover:bg-primary transition text-sm">Apply</button>
                    </div>

                    @if ($hasActiveFilters)
                        <a href="{{ $formAction }}" class="block text-center text-sm text-red-500 hover:underline" data-ajax-link>Clear all filters</a>
                    @endif
                </form>
            </aside>

            {{-- Products --}}
            <div class="lg:col-span-3" id="listing-results">
                @if (! empty($aiSearch))
                    @php
                        $aiChips = array_values(array_filter([
                            $aiSearch['keywords'] ? implode(' ', $aiSearch['keywords']) : null,
                            $category?->name,
                            $aiSearch['color'] ? 'Color: ' . $aiSearch['color'] : null,
                            $brands->whereIn('id', $aiSearch['brand_ids'])->pluck('name')->implode(', ') ?: null,
                            $aiSearch['min_price'] !== null ? 'From $' . number_format($aiSearch['min_price'], 2) : null,
                            $aiSearch['max_price'] !== null ? 'Up to $' . number_format($aiSearch['max_price'], 2) : null,
                            $aiSearch['sort'] ? ($sortOptions[$aiSearch['sort']] ?? null) : null,
                        ]));
                    @endphp
                    <div id="ai-search-banner" class="mb-6 p-4 rounded border border-sky-200 bg-sky-50 text-sm">
                        <p class="text-sky-900 mb-2"><i class="fa-solid fa-wand-magic-sparkles mr-1"></i> <strong>Smart search</strong> understood: {{ $aiSearch['summary'] ?: $searchQuery }}</p>
                        <div class="flex flex-wrap gap-2 mb-2">
                            @foreach ($aiChips as $chip)
                                <span class="bg-white border border-sky-200 text-sky-800 rounded-full px-3 py-0.5 text-xs">{{ $chip }}</span>
                            @endforeach
                        </div>
                        <a href="{{ route('shop', ['q' => $searchQuery, 'exact' => 1]) }}" class="text-sky-700 hover:underline text-xs">Search for the exact words "{{ $searchQuery }}" instead</a>
                    </div>
                @endif

                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
                    <p class="text-sm text-gray-500" id="listing-count" aria-live="polite">
                        @if ($products->total() > 0)
                            Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} {{ Str::plural('product', $products->total()) }}
                        @else
                            0 products
                        @endif
                    </p>
                    <label class="flex items-center gap-2 text-sm">
                        <span>Sort by</span>
                        <select id="listing-sort" class="border p-2 rounded bg-white focus:outline-none focus:border-primary">
                            @foreach ($sortOptions as $value => $label)
                                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if ($activeChips)
                    <div id="active-filters" class="flex flex-wrap gap-2 mb-6">
                        @foreach ($activeChips as [$label, $group, $value])
                            <button type="button" data-remove-filter="{{ $group }}" data-remove-value="{{ $value }}" class="bg-sky-50 border border-sky-200 text-sky-800 rounded-full pl-3 pr-2 py-1 text-xs hover:bg-sky-100" aria-label="Remove filter {{ $label }}">
                                {{ $label }} <i class="fa-solid fa-xmark ml-1"></i>
                            </button>
                        @endforeach
                    </div>
                @endif

                @if ($products->isEmpty())
                    <div id="listing-empty" class="text-center py-16 border rounded bg-gray-50">
                        <i class="fa-solid fa-box-open text-5xl text-gray-300 mb-4"></i>
                        <p class="text-gray-600 mb-4">No products found{{ $hasActiveFilters ? ' for the selected filters' : ' in this category yet' }}.</p>
                        <a href="{{ $hasActiveFilters ? $formAction : route('shop') }}" class="inline-block bg-sky-800 text-white px-6 py-2 rounded hover:bg-primary transition" data-ajax-link>
                            {{ $hasActiveFilters ? 'Clear filters' : 'Browse all products' }}
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 md:gap-6">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>

                    <div class="mt-10" id="listing-pagination">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
