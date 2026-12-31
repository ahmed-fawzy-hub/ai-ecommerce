<?php

namespace App\Services\AI;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\Frontend\CategoryService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Natural language search: turns "black running shoes under 50 dollars" into catalog filters
 * (keywords, category, brands, colour, price range, sort). Answers are cached per query.
 */
class AiSearchService
{
    /** Searches per visitor per minute that may call OpenAI (cached queries are free). */
    public const PER_MINUTE = 20;

    public function __construct(
        protected OpenAIClient $client,
        protected AiSettings $settings,
    ) {}

    /**
     * Should this query go through AI? Single words are plain searches.
     */
    public function shouldInterpret(string $query): bool
    {
        return $this->settings->enabled('search_enabled')
            && count(preg_split('/\s+/u', trim($query)) ?: []) >= 2;
    }

    /**
     * @return array{keywords: array<int, string>, category_id: int|null, brand_ids: array<int, int>, color: string|null, min_price: float|null, max_price: float|null, sort: string|null, summary: string}|null
     *               null when AI is off, failed or understood nothing
     */
    public function interpret(string $query, ?string $visitorKey = null): ?array
    {
        $query = trim(Str::limit($query, 100, ''));

        if (! $this->shouldInterpret($query)) {
            return null;
        }

        $cacheKey = 'ai_search:' . md5(mb_strtolower($query));

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey) ?: null;
        }

        if ($visitorKey && ! RateLimiter::attempt('ai-search:' . $visitorKey, self::PER_MINUTE, fn () => true)) {
            return null;
        }

        try {
            $result = $this->ask($query);
        } catch (RuntimeException) {
            Cache::put($cacheKey, false, now()->addMinutes(10));

            return null;
        }

        Cache::put($cacheKey, $result ?: false, now()->addDay());

        return $result;
    }

    protected function ask(string $query): ?array
    {
        $categories = Category::active()->orderBy('position')->get(['id', 'name', 'parent_id']);
        $brands = Brand::where('status', true)->orderBy('name')->get(['id', 'name']);
        $colors = Product::active()->whereNotNull('color')->where('color', '!=', '')->distinct()->limit(60)->pluck('color');
        $sorts = implode('|', array_keys(CategoryService::SORT_OPTIONS));

        $catalog = "CATEGORIES (id: name):\n" . $categories->map(fn ($c) => "{$c->id}: {$c->name}" . ($c->parent_id ? ' (subcategory of ' . ($categories->firstWhere('id', $c->parent_id)?->name ?? '?') . ')' : ''))->implode("\n")
            . "\n\nBRANDS (id: name):\n" . $brands->map(fn ($b) => "{$b->id}: {$b->name}")->implode("\n")
            . "\n\nCOLORS: " . $colors->implode(', ')
            . "\n\nSORT OPTIONS: {$sorts}";

        $system = $this->settings->prompt('search') . "\n"
            . "The shopper may write in any language; keywords must be in the catalog's language (English) and be product words only (no colours, prices, brands or filler words).\n"
            . "Use only ids from the lists. Leave a field null or empty when the shopper did not ask for it. Prices are numbers in the store currency.\n"
            . "\"cheap\" means sort price_asc; \"best\" or \"popular\" means sort popular; \"new\" means latest.\n"
            . "summary: a very short English description of what you understood, e.g. \"black running shoes under \$50\".\n"
            . 'Return only valid JSON: {"keywords": ["string"], "category_id": null, "brand_ids": [], "color": null, "min_price": null, "max_price": null, "sort": null, "summary": "string"}'
            . "\n\n" . $catalog;

        $data = $this->client->json($system, 'Shopper search: ' . $query, ['temperature' => 0, 'max_tokens' => 300]);

        $categoryId = (int) ($data['category_id'] ?? 0);
        $brandIds = collect($data['brand_ids'] ?? [])->map(fn ($id) => (int) $id)->intersect($brands->pluck('id'))->values()->all();
        $color = is_string($data['color'] ?? null) ? $colors->first(fn ($c) => mb_strtolower($c) === mb_strtolower(trim($data['color']))) ?? trim($data['color']) : null;
        $min = is_numeric($data['min_price'] ?? null) && $data['min_price'] >= 0 ? (float) $data['min_price'] : null;
        $max = is_numeric($data['max_price'] ?? null) && $data['max_price'] > 0 ? (float) $data['max_price'] : null;

        $result = [
            'keywords' => collect($data['keywords'] ?? [])->filter(fn ($k) => is_string($k) && mb_strlen(trim($k)) >= 2)->map(fn ($k) => Str::limit(trim($k), 40, ''))->take(5)->values()->all(),
            'category_id' => $categories->contains('id', $categoryId) ? $categoryId : null,
            'brand_ids' => $brandIds,
            'color' => $color ? Str::limit($color, 40, '') : null,
            'min_price' => $min,
            'max_price' => $max !== null && $min !== null && $max < $min ? null : $max,
            'sort' => array_key_exists((string) ($data['sort'] ?? ''), CategoryService::SORT_OPTIONS) ? $data['sort'] : null,
            'summary' => Str::limit(trim((string) ($data['summary'] ?? '')), 120, ''),
        ];

        $understood = $result['keywords'] || $result['category_id'] || $result['brand_ids'] || $result['color']
            || $result['min_price'] !== null || $result['max_price'] !== null || $result['sort'];

        return $understood ? $result : null;
    }
}
