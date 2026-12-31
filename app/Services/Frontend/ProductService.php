<?php

namespace App\Services\Frontend;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

class ProductService
{
    /**
     * Fetch a single active product by slug along with its gallery,
     * variants, attributes, color variations, and related products.
     *
     * @return array{
     *     product: Product,
     *     colorVariations: Collection<int, Product>,
     *     galleryImages: SupportCollection<int, array{path: string, alt: string}>,
     *     relatedProducts: Collection<int, Product>
     * }
     */
    public function getProductDetail(string $slug): array
    {
        $product = Product::active()
            ->with([
                'category',
                'brand',
                'images' => fn ($query) => $query->where('status', true)->orderBy('position'),
                'variants' => fn ($query) => $query->where('status', true)->orderBy('position'),
                'attributeValues.attribute',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $product->increment('views');

        return [
            'product' => $product,
            'colorVariations' => $this->getColorVariations($product),
            'galleryImages' => $this->buildGalleryImages($product),
            'relatedProducts' => $this->getRelatedProducts($product),
        ];
    }

    /**
     * Fetch all active products sharing the same product_family code.
     *
     * @return Collection<int, Product>
     */
    public function getColorVariations(Product $product): Collection
    {
        if (blank($product->product_family)) {
            return new Collection();
        }

        return Product::active()
            ->select(['id', 'name', 'slug', 'product_family', 'color', 'image', 'price', 'sale_price', 'stock'])
            ->where('product_family', $product->product_family)
            ->orderBy('id')
            ->get();
    }

    /**
     * Combine the main product image and active gallery images without duplicates.
     *
     * @return SupportCollection<int, array{path: string, alt: string}>
     */
    protected function buildGalleryImages(Product $product): SupportCollection
    {
        $images = collect();

        if (filled($product->image)) {
            $images->push([
                'path' => $product->image,
                'alt' => $product->name,
            ]);
        }

        foreach ($product->images as $image) {
            if (filled($image->image) && $image->image !== $product->image) {
                $images->push([
                    'path' => $image->image,
                    'alt' => $image->alt_text ?: $product->name,
                ]);
            }
        }

        return $images;
    }

    /**
     * Fetch active products in the same category, excluding the current product family.
     *
     * @return Collection<int, Product>
     */
    protected function getRelatedProducts(Product $product, int $limit = 4): Collection
    {
        return Product::active()
            ->select(['id', 'category_id', 'brand_id', 'name', 'slug', 'color', 'image', 'price', 'sale_price', 'stock'])
            ->with('brand:id,name')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->when(
                filled($product->product_family),
                fn ($query) => $query->where(function ($subQuery) use ($product) {
                    $subQuery->whereNull('product_family')
                        ->orWhere('product_family', '!=', $product->product_family);
                })
            )
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
