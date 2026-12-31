<?php

namespace App\Services\Frontend;

use App\Models\Brand;
use App\Models\Category;
use App\Models\AttributeValue;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryService
{
    public const SORT_OPTIONS = [
        'latest' => 'Newest',
        'popular' => 'Most Popular',
        'price_asc' => 'Price: Low to High',
        'price_desc' => 'Price: High to Low',
        'name' => 'Name: A to Z',
    ];

    public const PER_PAGE = 12;

    /** The price the customer pays: sale price when it is a real discount, otherwise the regular price. */
    protected const EFFECTIVE_PRICE_SQL = 'CASE WHEN sale_price > 0 AND sale_price < price THEN sale_price ELSE price END';

    /** @var Collection<int, Category>|null */
    protected ?Collection $activeCategories = null;

    public function findActiveCategory(string $slug): Category
    {
        return Category::active()->where('slug', $slug)->firstOrFail();
    }

    /**
     * Products of a category (and all its active subcategories), or of the whole shop when $category is null.
     *
     * @param  array{q?: string|null, brand?: array<int|string>|null, min_price?: numeric|null, max_price?: numeric|null, sort?: string|null}  $filters
     * @return array{category: Category|null, products: LengthAwarePaginator, subcategories: Collection, breadcrumbs: array<int, Category>, brands: Collection, filters: array, sortOptions: array<string, string>}
     */
    /** Query parameters that are not attribute filters. */
    public const RESERVED_PARAMS = ['q', 'category', 'brand', 'size', 'color', 'min_price', 'max_price', 'sort', 'page', 'exact'];

    /** Quick price ranges in the sidebar: [min, max|null]. Only ranges that have products are shown. */
    public const PRICE_RANGES = [[0, 25], [25, 50], [50, 100], [100, 200], [200, null]];

    /** Usual clothing sizes come first, in this order; anything else follows alphabetically. */
    protected const SIZE_ORDER = ['xxs', 'xs', 's', 'small', 'm', 'medium', 'l', 'large', 'xl', 'xxl', '2xl', 'xxxl', '3xl', '4xl'];

    /**
     * Products of a category (or the whole shop) with every filter, plus the filter options to show.
     *
     * Filters (all optional): q, ai + keywords (AI search), brand, size, color (arrays or comma separated
     * slugs; brand also takes ids), min_price, max_price, sort, attributes [attribute slug => value slugs].
     */
    public function getListing(?Category $category, array $filters): array
    {
        $categoryIds = $category ? $this->getDescendantIds($category) : null;

        // Category + search: the options in the sidebar come from these products.
        $baseQuery = Product::active()
            ->when($categoryIds, fn (Builder $query) => $query->whereIn('category_id', $categoryIds))
            // AI search: every keyword must appear somewhere (name, texts, category or brand).
            ->when(! empty($filters['keywords']), function (Builder $query) use ($filters) {
                foreach ((array) $filters['keywords'] as $keyword) {
                    $term = '%' . trim($keyword) . '%';
                    $query->where(fn (Builder $q) => $q->where('name', 'like', $term)
                        ->orWhere('short_description', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', $term))
                        ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', $term)));
                }
            })
            ->when(filled($filters['q'] ?? null) && empty($filters['ai']), function (Builder $query) use ($filters) {
                $term = '%' . trim($filters['q']) . '%';
                $query->where(fn (Builder $q) => $q->where('name', 'like', $term)
                    ->orWhere('short_description', 'like', $term)
                    ->orWhere('sku', 'like', $term));
            });

        $options = $this->filterOptions($baseQuery);

        // Subcategories of this category (top-level categories in the shop), each with its product count.
        $subcategories = $category
            ? $this->getActiveCategories()->where('parent_id', $category->id)->sortBy('position')->values()
            : $this->getActiveCategories()->whereNull('parent_id')->sortBy('position')->values();
        $countsByCategory = (clone $baseQuery)->toBase()->selectRaw('category_id, COUNT(*) as aggregate')->groupBy('category_id')->pluck('aggregate', 'category_id');
        $descendants = $subcategories->mapWithKeys(fn (Category $sub) => [$sub->id => $this->getDescendantIds($sub)]);
        $subcategories->each(function (Category $sub) use ($countsByCategory, $descendants) {
            $sub->products_count = (int) collect($descendants[$sub->id])->sum(fn ($id) => $countsByCategory[$id] ?? 0);
        });
        $chosenCategories = $this->pick($filters['category'] ?? null, $subcategories->map(fn (Category $sub) => ['slug' => $sub->slug])->all());
        $chosenCategorySlugs = array_column($chosenCategories, 'slug');
        $filterCategoryIds = $subcategories->whereIn('slug', $chosenCategorySlugs)->flatMap(fn (Category $sub) => $descendants[$sub->id])->unique()->values()->all();

        // Turn the requested slugs into real values; unknown ones are ignored.
        $brandIds = $this->selectedBrandIds($filters['brand'] ?? null, $options['brands']);
        $sizes = $this->pick($filters['size'] ?? null, $options['sizes']);
        $colors = $this->pick($filters['color'] ?? null, $options['colors']);
        $attributeValueIds = [];
        foreach ($options['attributes'] as $attribute) {
            $chosen = $this->pick($filters['attributes'][$attribute['slug']] ?? null, $attribute['values']);
            if ($chosen) {
                $attributeValueIds[$attribute['slug']] = collect($attribute['values'])->whereIn('slug', array_column($chosen, 'slug'))->pluck('id')->all();
            }
        }

        $minPrice = is_numeric($filters['min_price'] ?? null) ? (float) $filters['min_price'] : null;
        $maxPrice = is_numeric($filters['max_price'] ?? null) ? (float) $filters['max_price'] : null;
        $sort = array_key_exists($filters['sort'] ?? '', self::SORT_OPTIONS) ? $filters['sort'] : 'latest';

        $products = (clone $baseQuery)
            ->select(HomeService::CARD_COLUMNS)
            ->with('brand:id,name')
            ->when($filterCategoryIds, fn (Builder $query) => $query->whereIn('category_id', $filterCategoryIds))
            ->when($brandIds, fn (Builder $query) => $query->whereIn('brand_id', $brandIds))
            ->when($colors, fn (Builder $query) => $query->whereIn('color', array_column($colors, 'value')))
            ->when($sizes, fn (Builder $query) => $query->whereHas('variants', fn (Builder $v) => $v->where('status', true)->whereIn('size', array_column($sizes, 'value'))))
            // Values of one attribute are OR-ed, different attributes are AND-ed.
            ->tap(function (Builder $query) use ($attributeValueIds) {
                foreach ($attributeValueIds as $ids) {
                    $query->whereHas('attributeValues', fn (Builder $v) => $v->whereIn('atribute_values.id', $ids));
                }
            })
            ->when($minPrice !== null, fn (Builder $query) => $query->whereRaw(self::EFFECTIVE_PRICE_SQL . ' >= CAST(? AS DECIMAL(10,2))', [$minPrice]))
            ->when($maxPrice !== null, fn (Builder $query) => $query->whereRaw(self::EFFECTIVE_PRICE_SQL . ' <= CAST(? AS DECIMAL(10,2))', [$maxPrice]))
            ->tap(fn (Builder $query) => $this->applySort($query, $sort))
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $selected = [
            'category' => $chosenCategorySlugs,
            'brand' => $options['brands']->whereIn('id', $brandIds)->pluck('slug')->all(),
            'size' => array_column($sizes, 'slug'),
            'color' => array_column($colors, 'slug'),
            'attributes' => collect($attributeValueIds)->map(fn ($ids, $slug) => collect(collect($options['attributes'])->firstWhere('slug', $slug)['values'])->whereIn('id', $ids)->pluck('slug')->all())->all(),
        ];

        return [
            'category' => $category,
            'products' => $products,
            'subcategories' => $subcategories,
            'priceRanges' => $this->priceRanges($baseQuery),
            'breadcrumbs' => $category ? $this->getBreadcrumbs($category) : [],
            'brands' => $options['brands'],
            'sizes' => $options['sizes'],
            'colors' => $options['colors'],
            'attributeFilters' => $options['attributes'],
            'filters' => [
                'q' => $filters['q'] ?? null,
                'brand' => $brandIds,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'sort' => $sort,
                'selected' => $selected,
            ],
            'hasActiveFilters' => $filterCategoryIds || $brandIds || $sizes || $colors || $attributeValueIds || $minPrice !== null || $maxPrice !== null || filled($filters['q'] ?? null),
            'sortOptions' => self::SORT_OPTIONS,
        ];
    }

    /**
     * Brands, sizes, colours and attribute values of the given products, each with how many products have it.
     */
    public function filterOptions(Builder $baseQuery): array
    {
        $productIds = (clone $baseQuery)->select('products.id');

        $brandCounts = (clone $baseQuery)->whereNotNull('brand_id')->groupBy('brand_id')->selectRaw('brand_id, COUNT(*) as aggregate')->pluck('aggregate', 'brand_id');
        $brands = Brand::where('status', true)->whereIn('id', $brandCounts->keys())->orderBy('name')->get(['id', 'name', 'slug'])
            ->each(fn (Brand $brand) => $brand->setAttribute('products_count', (int) $brandCounts[$brand->id]));

        $colors = (clone $baseQuery)->whereNotNull('color')->where('color', '!=', '')->groupBy('color')->selectRaw('color, COUNT(*) as aggregate')->pluck('aggregate', 'color')
            ->map(fn ($count, $color) => ['value' => (string) $color, 'slug' => Str::slug((string) $color), 'label' => (string) $color, 'count' => (int) $count])
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)->values()->all();

        $sizes = ProductVariant::query()->where('status', true)->whereIn('product_id', $productIds)
            ->groupBy('size')->selectRaw('size, COUNT(DISTINCT product_id) as aggregate')->pluck('aggregate', 'size')
            ->map(fn ($count, $size) => ['value' => (string) $size, 'slug' => Str::slug((string) $size), 'label' => (string) $size, 'count' => (int) $count])
            ->sortBy(fn ($size) => [($i = array_search(strtolower($size['slug']), self::SIZE_ORDER, true)) === false ? 999 : $i, strtolower($size['label'])])
            ->values()->all();

        $valueCounts = DB::table('attribute_value_product')->whereIn('product_id', $productIds)
            ->groupBy('attribute_value_id')->selectRaw('attribute_value_id, COUNT(DISTINCT product_id) as aggregate')->pluck('aggregate', 'attribute_value_id');

        $attributes = $valueCounts->isEmpty() ? collect() : AttributeValue::query()
            ->whereIn('id', $valueCounts->keys())->where('status', true)
            ->whereHas('attribute', fn (Builder $a) => $a->where('status', true))
            ->with('attribute:id,name,slug')
            ->orderBy('value')
            ->get()
            ->groupBy('atribute_id')
            ->map(fn ($values) => [
                'name' => Str::headline($values->first()->attribute->name), // "fabric" -> "Fabric"
                'slug' => $this->attributeParam($values->first()->attribute->slug),
                'values' => $values->map(fn (AttributeValue $v) => ['id' => $v->id, 'value' => $v->value, 'slug' => Str::slug($v->value) ?: (string) $v->id, 'label' => $v->value, 'count' => (int) $valueCounts[$v->id]])->values()->all(),
            ])
            ->sortBy('name')
            ->values();

        return ['brands' => $brands, 'colors' => $colors, 'sizes' => $sizes, 'attributes' => $attributes->all()];
    }

    /** URL parameter of an attribute: its slug, prefixed when it clashes with a built-in parameter. */
    public function attributeParam(string $slug): string
    {
        return in_array($slug, self::RESERVED_PARAMS, true) ? 'attr-' . $slug : $slug;
    }

    /** "a,b" or ['a', 'b'] -> ['a', 'b'] */
    protected function toList(mixed $value): array
    {
        if (is_array($value)) {
            $items = array_merge(...array_map(fn ($item) => is_scalar($item) ? explode(',', (string) $item) : [], array_values($value)) ?: [[]]);
        } else {
            $items = is_scalar($value) ? explode(',', (string) $value) : [];
        }

        return array_slice(array_values(array_filter(array_map(fn ($item) => trim((string) $item), $items), fn ($item) => $item !== '')), 0, 50);
    }

    /** Options whose slug (or value) was requested. */
    protected function pick(mixed $requested, array $options): array
    {
        $wanted = array_map(fn ($item) => Str::slug($item), $this->toList($requested));

        return $wanted ? array_values(array_filter($options, fn ($option) => in_array($option['slug'], $wanted, true))) : [];
    }

    /** Brand ids from slugs ("apple,samsung") or ids (brand[]=3). */
    protected function selectedBrandIds(mixed $requested, Collection $brands): array
    {
        $wanted = $this->toList($requested);

        return $brands->filter(fn (Brand $brand) => in_array((string) $brand->id, $wanted, true) || in_array($brand->slug, $wanted, true))
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * PRICE_RANGES that have products (by the price the customer pays), with their counts, in one query.
     *
     * @return array<int, array{min: float, max: float|null, label: string, count: int}>
     */
    protected function priceRanges(Builder $baseQuery): array
    {
        $selects = [];
        foreach (self::PRICE_RANGES as $i => [$min, $max]) {
            $condition = self::EFFECTIVE_PRICE_SQL . ' >= ' . (float) $min . ($max !== null ? ' AND ' . self::EFFECTIVE_PRICE_SQL . ' <= ' . (float) $max : '');
            $selects[] = "SUM(CASE WHEN {$condition} THEN 1 ELSE 0 END) as r{$i}";
        }
        $row = (array) (clone $baseQuery)->toBase()->selectRaw(implode(', ', $selects))->first();

        $ranges = [];
        foreach (self::PRICE_RANGES as $i => [$min, $max]) {
            $count = (int) ($row["r{$i}"] ?? 0);
            if ($count > 0) {
                $ranges[] = [
                    'min' => (float) $min,
                    'max' => $max === null ? null : (float) $max,
                    'label' => $max === null ? '$' . $min . ' & above' : ($min == 0 ? 'Under $' . $max : '$' . $min . ' – $' . $max),
                    'count' => $count,
                ];
            }
        }

        return $ranges;
    }

    /**
     * The category id plus the ids of all its active subcategories, at any depth.
     *
     * @return array<int, int>
     */
    public function getDescendantIds(Category $category): array
    {
        $byParent = $this->getActiveCategories()->groupBy('parent_id');
        $ids = [$category->id];
        $queue = [$category->id];

        while ($queue) {
            $parentId = array_shift($queue);

            foreach ($byParent->get($parentId, []) as $child) {
                if (! in_array($child->id, $ids, true)) {
                    $ids[] = $child->id;
                    $queue[] = $child->id;
                }
            }
        }

        return $ids;
    }

    /**
     * Parents from the top level down to the category itself.
     *
     * @return array<int, Category>
     */
    public function getBreadcrumbs(Category $category): array
    {
        $all = Category::get(['id', 'parent_id', 'name', 'slug'])->keyBy('id');
        $trail = [];
        $current = $category;

        while ($current && count($trail) < 10) {
            array_unshift($trail, $current);
            $current = $current->parent_id ? $all->get($current->parent_id) : null;
        }

        return $trail;
    }

    protected function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'popular' => $query->orderByDesc('sales_count')->orderByDesc('views'),
            'price_asc' => $query->orderByRaw(self::EFFECTIVE_PRICE_SQL . ' asc'),
            'price_desc' => $query->orderByRaw(self::EFFECTIVE_PRICE_SQL . ' desc'),
            'name' => $query->orderBy('name'),
            default => $query->latest('id'),
        };
    }

    /** @return Collection<int, Category> */
    protected function getActiveCategories(): Collection
    {
        return $this->activeCategories ??= Category::active()->get(['id', 'parent_id', 'name', 'slug', 'image', 'position']);
    }
}
