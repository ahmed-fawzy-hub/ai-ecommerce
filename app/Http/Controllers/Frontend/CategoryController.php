<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\CategoryService;
use App\Services\AI\AiSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService,
    ) {}

    /**
     * All products (also used for search results).
     */
    public function shop(Request $request, AiSearchService $aiSearch): View|JsonResponse
    {
        $filters = $this->filters($request);
        $query = trim((string) ($filters['q'] ?? ''));
        $ai = $query !== '' && ! $request->boolean('exact') ? $aiSearch->interpret($query, $request->ip()) : null;

        if ($ai) {
            $data = $this->aiListing($ai, $filters);

            if ($data) {
                return $this->render($request, $data + ['aiSearch' => $ai, 'searchQuery' => $query]);
            }
        }

        return $this->render($request, $this->categoryService->getListing(null, $filters) + ['aiSearch' => null, 'searchQuery' => $query]);
    }

    /**
     * Listing built from the AI filters. Filters the shopper set by hand win over the AI ones.
     * If nothing matches, the keywords are dropped; if still nothing, null (plain search is used).
     */
    protected function aiListing(array $ai, array $filters): ?array
    {
        $category = $ai['category_id'] ? \App\Models\Category::active()->find($ai['category_id']) : null;

        $merged = [
            'q' => $filters['q'],
            'ai' => true,
            'keywords' => $ai['keywords'],
            'color' => filled($filters['color'] ?? null) ? $filters['color'] : $ai['color'],
            'size' => $filters['size'] ?? null,
            'attributes' => $filters['attributes'] ?? [],
            'brand' => filled($filters['brand'] ?? null) ? $filters['brand'] : $ai['brand_ids'],
            'min_price' => $filters['min_price'] ?? $ai['min_price'],
            'max_price' => $filters['max_price'] ?? $ai['max_price'],
            'sort' => $filters['sort'] ?? $ai['sort'],
        ];

        $data = $this->categoryService->getListing($category, $merged);

        // The AI asked for a colour the store does not have: its filters cannot be honoured.
        if ($merged['color'] && $data['filters']['selected']['color'] === []) {
            return null;
        }

        if ($data['products']->total() === 0 && $merged['keywords']) {
            $data = $this->categoryService->getListing($category, ['keywords' => []] + $merged);
        }

        return $data['products']->total() > 0 ? $data : null;
    }

    /**
     * Products of one category and its subcategories.
     */
    public function listing(Request $request, string $slug): View|JsonResponse
    {
        $category = $this->categoryService->findActiveCategory($slug);

        return $this->render($request, $this->categoryService->getListing($category, $this->filters($request)));
    }

    /**
     * Filters from the query string. Lists may be comma separated (?brand=apple,samsung) or arrays (?brand[]=3).
     * Any other parameter is treated as an attribute filter (?material=cotton,wool).
     */
    protected function filters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable'],
            'brand' => ['nullable'],
            'brand.*' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable'],
            'color' => ['nullable'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'sort' => ['nullable', 'string', 'max:20'],
        ]);

        $validated['attributes'] = collect($request->query())
            ->except(CategoryService::RESERVED_PARAMS)
            ->filter(fn ($value, $key) => is_string($key) && strlen($key) <= 60 && (is_string($value) || is_array($value)))
            ->all();

        return $validated;
    }

    /**
     * Full page, or for AJAX requests the listing HTML as JSON so the page can update without reloading.
     */
    protected function render(Request $request, array $data): View|JsonResponse
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'html' => view('frontend.categories.partials.listing-page', $data)->render(),
                'title' => view('frontend.categories.partials.page-title', $data)->render(),
                'url' => $request->fullUrl(),
            ]);
        }

        return view('frontend.categories.listing', $data);
    }
}
