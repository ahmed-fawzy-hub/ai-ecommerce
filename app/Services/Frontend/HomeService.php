<?php

namespace App\Services\Frontend;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class HomeService
{
    /** Columns a product card needs. */
    public const CARD_COLUMNS = ['id', 'category_id', 'brand_id', 'name', 'slug', 'image', 'price', 'sale_price', 'stock', 'featured', 'created_at'];

    /**
     * Everything the home page shows.
     *
     * @return array{sliderBanners: Collection, gridBanners: Collection, categories: Collection, featuredProducts: Collection, newProducts: Collection, bestSellers: Collection}
     */
    public function getHomeData(): array
    {
        return [
            'sliderBanners' => $this->getBanners('slider'),
            'gridBanners' => $this->getBanners('grid', 3),
            'categories' => $this->getTopCategories(),
            'featuredProducts' => $this->productsQuery()->where('featured', true)->latest('id')->limit(8)->get(),
            'newProducts' => $this->productsQuery()->latest('id')->limit(8)->get(),
            'bestSellers' => $this->productsQuery()->where('sales_count', '>', 0)->orderByDesc('sales_count')->limit(8)->get(),
        ];
    }

    protected function getBanners(string $type, ?int $limit = null): Collection
    {
        return Banner::active()
            ->where('type', $type)
            ->orderBy('position')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get();
    }

    protected function getTopCategories(): Collection
    {
        return Category::active()
            ->whereNull('parent_id')
            ->orderBy('position')
            ->get(['id', 'name', 'slug', 'image']);
    }

    protected function productsQuery()
    {
        return Product::active()
            ->select(self::CARD_COLUMNS)
            ->with('brand:id,name');
    }
}
