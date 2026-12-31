<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo catalog for trying the store: fashion products with brands, colours, sizes, attributes,
 * colour families, sale prices, key features, FAQs and specifications, plus simple generated images
 * and home page banners.
 *
 * Safe to run again: everything is matched by slug/SKU and updated instead of duplicated.
 *   php artisan db:seed --class=DemoCatalogSeeder
 */
class DemoCatalogSeeder extends Seeder
{
    protected const COLORS = [
        'Black' => '#1f2937', 'White' => '#f3f4f6', 'Blue' => '#2563eb', 'Navy' => '#1e3a8a', 'Red' => '#dc2626',
        'Gray' => '#6b7280', 'Green' => '#16a34a', 'Brown' => '#92400e', 'Beige' => '#d6c7a1', 'Pink' => '#ec4899',
    ];

    protected const CLOTHING_SIZES = ['S', 'M', 'L', 'XL'];

    protected const SHOE_SIZES = ['40', '41', '42', '43', '44'];

    public function run(): void
    {
        $fashion = Category::firstOrCreate(['slug' => 'fashion'], ['name' => 'Fashion', 'status' => true]);
        $categories = [
            'tshirts' => $this->category('T-Shirts', 't-shirts', $fashion, 1),
            'shirts' => $this->category('Shirts', 'shirts', $fashion, 2),
            'shoes' => $this->category('Shoes', 'shoes', $fashion, 3),
        ];
        $categories['running'] = $this->category('Running Shoes', 'running-shoes', $categories['shoes'], 1);
        $categories['sneakers'] = $this->category('Sneakers', 'sneakers', $categories['shoes'], 2);
        $categories['sandals'] = $this->category('Sandals', 'sandals', $categories['shoes'], 3);

        $brand = fn (string $name) => Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'status' => true]);

        foreach ($this->products() as $data) {
            $this->product($data, $categories[$data['category']], $brand($data['brand']));
        }

        $this->banners();

        $this->command?->info('Demo catalog ready: ' . count($this->products()) . ' products, 3 banners.');
    }

    protected function category(string $name, string $slug, Category $parent, int $position): Category
    {
        return Category::updateOrCreate(['slug' => $slug], [
            'name' => $name,
            'parent_id' => $parent->id,
            'level' => $parent->level + 1,
            'position' => $position,
            'status' => true,
        ]);
    }

    protected function product(array $data, Category $category, Brand $brand): void
    {
        $slug = Str::slug($data['name'] . ' ' . $data['color']);
        $skuBase = strtoupper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $data['name']), 10, '')) . '-' . strtoupper(substr($data['color'], 0, 3));

        $product = Product::updateOrCreate(['slug' => $slug], [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'product_family' => Str::slug($data['name']),
            'color' => $data['color'],
            'name' => $data['name'] . ' - ' . $data['color'],
            'short_description' => $data['short'],
            'description' => $data['description'],
            'key_features' => $data['features'] ?? null,
            'faqs' => $data['faqs'] ?? null,
            'specifications' => $data['specs'] ?? null,
            'price' => $data['price'],
            'sale_price' => $data['sale'] ?? null,
            'sku' => $skuBase,
            'stock' => 0, // set below from the sizes
            'image' => $this->image("products/demo/{$slug}.svg", $data['color'], $brand->name, $data['name'], $data['icon']),
            'featured' => $data['featured'] ?? false,
            'status' => true,
            'sales_count' => $data['sold'] ?? 0,
            'views' => ($data['sold'] ?? 0) * 7,
            'meta_title' => $data['name'] . ' - ' . $data['color'] . ' | ' . $brand->name,
            'meta_description' => Str::limit($data['short'], 155),
        ]);

        // Sizes: every size has its own stock; the product stock is their sum.
        $sizes = $data['sizes'];
        $stock = 0;
        foreach ($sizes as $i => $size) {
            $sizeStock = $data['stock'][$i] ?? 5;
            $stock += $sizeStock;
            $product->variants()->updateOrCreate(['sku' => $skuBase . '-' . $size], [
                'size' => $size,
                'price' => $data['sale'] ?? $data['price'],
                'stock' => $sizeStock,
                'position' => $i + 1,
                'status' => true,
            ]);
        }
        $product->variants()->whereNotIn('size', $sizes)->delete();
        $product->update(['stock' => $stock]);

        // Attributes (fabric, fit, ...): created if missing, then attached.
        $valueIds = [];
        foreach ($data['attributes'] ?? [] as $attributeSlug => $value) {
            $attribute = Attribute::firstOrCreate(['slug' => $attributeSlug], ['name' => $attributeSlug, 'status' => true]);
            $valueIds[] = AttributeValue::firstOrCreate(['atribute_id' => $attribute->id, 'value' => $value])->id;
        }
        $product->attributeValues()->sync($valueIds);
    }

    /** A simple product picture: the product colour with a symbol and the name. */
    protected function image(string $path, string $color, string $brand, string $name, string $icon): string
    {
        $bg = self::COLORS[$color] ?? '#64748b';
        $light = in_array($color, ['White', 'Beige'], true);
        $fg = $light ? '#1f2937' : '#ffffff';
        $shapes = [
            'tshirt' => '<path d="M150 120 L210 95 Q250 125 290 95 L350 120 L385 190 L340 210 L330 180 L330 360 L170 360 L170 180 L160 210 L115 190 Z"/>',
            'shirt' => '<path d="M150 120 L210 95 L250 130 L290 95 L350 120 L385 200 L340 215 L330 185 L330 360 L170 360 L170 185 L160 215 L115 200 Z"/><path d="M250 130 L250 360" stroke="' . $bg . '" stroke-width="4"/>',
            'shoe' => '<path d="M110 300 Q115 220 170 210 L230 200 Q260 245 320 250 L380 262 Q405 270 400 300 Z"/><rect x="105" y="300" width="300" height="22" rx="10"/>',
            'sandal' => '<rect x="120" y="280" width="270" height="34" rx="17"/><path d="M180 280 Q190 215 230 215 L260 215 Q300 215 300 280" fill="none" stroke="' . $fg . '" stroke-width="20" opacity=".8"/>',
        ];
        $title = htmlspecialchars($name, ENT_XML1);
        $brandText = htmlspecialchars(strtoupper($brand), ENT_XML1);

        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="500" height="500" viewBox="0 0 500 500">
  <rect width="500" height="500" fill="{$bg}"/>
  <circle cx="250" cy="235" r="175" fill="{$fg}" opacity=".08"/>
  <g fill="{$fg}" opacity=".9">{$shapes[$icon]}</g>
  <text x="250" y="60" text-anchor="middle" font-family="Arial, sans-serif" font-size="24" font-weight="bold" letter-spacing="4" fill="{$fg}" opacity=".85">{$brandText}</text>
  <text x="250" y="430" text-anchor="middle" font-family="Arial, sans-serif" font-size="26" fill="{$fg}">{$title}</text>
  <text x="250" y="465" text-anchor="middle" font-family="Arial, sans-serif" font-size="18" fill="{$fg}" opacity=".7">{$color}</text>
</svg>
SVG;

        Storage::disk('public')->put($path, $svg);

        return $path;
    }

    protected function banners(): void
    {
        $banners = [
            ['New Season Sneakers', 'Up to 30% off on selected brands', '#1e3a8a', '#2563eb', '/category/sneakers', 'slider', 1],
            ['Run Further', 'Running shoes for every distance', '#14532d', '#16a34a', '/category/running-shoes', 'slider', 2],
            ['Summer T-Shirts', 'Fresh colours from $19', '#9a3412', '#ea580c', '/category/t-shirts', 'grid', 1],
        ];

        foreach ($banners as [$title, $subtitle, $from, $to, $link, $type, $position]) {
            $path = 'banners/demo/' . Str::slug($title) . '.svg';
            [$w, $h] = $type === 'slider' ? [1600, 600] : [800, 500];
            $t = htmlspecialchars($title, ENT_XML1);
            $s = htmlspecialchars($subtitle, ENT_XML1);
            $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$w}" height="{$h}" viewBox="0 0 {$w} {$h}">
  <defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="{$from}"/><stop offset="1" stop-color="{$to}"/></linearGradient></defs>
  <rect width="{$w}" height="{$h}" fill="url(#g)"/>
  <circle cx="{$w}" cy="0" r="{$h}" fill="#fff" opacity=".07"/>
  <text x="80" y="{$this->half($h, -10)}" font-family="Arial, sans-serif" font-size="{$this->size($type, 72, 48)}" font-weight="bold" fill="#fff">{$t}</text>
  <text x="80" y="{$this->half($h, 50)}" font-family="Arial, sans-serif" font-size="{$this->size($type, 32, 24)}" fill="#fff" opacity=".9">{$s}</text>
</svg>
SVG;
            Storage::disk('public')->put($path, $svg);

            Banner::updateOrCreate(['title' => $title], ['image' => $path, 'link' => $link, 'type' => $type, 'position' => $position, 'status' => true]);
        }
    }

    protected function half(int $h, int $offset): int
    {
        return (int) ($h / 2) + $offset;
    }

    protected function size(string $type, int $slider, int $grid): int
    {
        return $type === 'slider' ? $slider : $grid;
    }

    protected function products(): array
    {
        $teeFaqs = [
            ['question' => 'Does it shrink after washing?', 'answer' => 'Wash it cold and tumble dry low; it keeps its size and shape.'],
            ['question' => 'How does the sizing run?', 'answer' => 'True to size. Choose one size up for a looser fit.'],
        ];
        $shoeFaqs = [
            ['question' => 'Do these shoes run true to size?', 'answer' => 'Yes, most customers order their usual EU size.'],
            ['question' => 'Can I return them if they do not fit?', 'answer' => 'Unworn shoes can be returned within 14 days of delivery.'],
        ];

        $tee = fn (string $name, string $brand, string $color, float $price, ?float $sale, array $attrs, int $sold = 0, bool $featured = false, array $stock = []) => [
            'name' => $name, 'brand' => $brand, 'color' => $color, 'category' => 'tshirts', 'icon' => 'tshirt',
            'price' => $price, 'sale' => $sale, 'sizes' => self::CLOTHING_SIZES, 'stock' => $stock ?: [6, 10, 8, 4],
            'attributes' => $attrs + ['sleeve' => 'Short Sleeve', 'occasion' => 'Casual'], 'sold' => $sold, 'featured' => $featured,
            'short' => "{$brand} {$name} in {$color}: a soft everyday tee that goes with everything.",
            'description' => "The {$name} by {$brand} is made for all-day comfort. Breathable fabric, a clean crew neck and a fit that keeps its shape wash after wash. Pair it with jeans, shorts or joggers.",
            'features' => ['Soft, breathable fabric', 'Classic crew neck', 'Keeps its shape after washing', 'Easy to match with any outfit'],
            'faqs' => $teeFaqs,
            'specs' => ['Neckline' => 'Crew neck', 'Care' => 'Machine wash cold', 'Origin' => 'Imported'],
        ];

        $shoe = fn (string $name, string $brand, string $color, string $category, float $price, ?float $sale, string $occasion, int $sold = 0, bool $featured = false, array $stock = []) => [
            'name' => $name, 'brand' => $brand, 'color' => $color, 'category' => $category, 'icon' => $category === 'sandals' ? 'sandal' : 'shoe',
            'price' => $price, 'sale' => $sale, 'sizes' => self::SHOE_SIZES, 'stock' => $stock ?: [3, 6, 8, 6, 2],
            'attributes' => ['occasion' => $occasion], 'sold' => $sold, 'featured' => $featured,
            'short' => "{$brand} {$name} in {$color}, made for comfort from the first step.",
            'description' => "The {$brand} {$name} combines a cushioned midsole, a grippy outsole and a breathable upper. Built for long days on your feet, in {$color}.",
            'features' => ['Cushioned midsole for all-day comfort', 'Breathable upper', 'Durable rubber outsole', 'Padded collar and tongue'],
            'faqs' => $shoeFaqs,
            'specs' => ['Upper' => $category === 'sandals' ? 'Suede leather' : 'Mesh and synthetic', 'Sole' => 'Rubber', 'Closure' => $category === 'sandals' ? 'Adjustable buckles' : 'Lace-up', 'Sizes' => 'EU 40-44'],
        ];

        return [
            // T-Shirts: one colour family with three colours, so the colour switcher on the product page has something to show.
            $tee('Dri-FIT Training Tee', 'Nike', 'Black', 35, 28, ['fabric' => 'Polyester', 'fit' => 'Slim', 'pattern' => 'Solid', 'occasion' => 'Sports'], 120, true),
            $tee('Dri-FIT Training Tee', 'Nike', 'White', 35, null, ['fabric' => 'Polyester', 'fit' => 'Slim', 'pattern' => 'Solid', 'occasion' => 'Sports'], 64),
            $tee('Dri-FIT Training Tee', 'Nike', 'Blue', 35, null, ['fabric' => 'Polyester', 'fit' => 'Slim', 'pattern' => 'Solid', 'occasion' => 'Sports'], 31),
            $tee('Essentials Logo Tee', 'Adidas', 'Gray', 25, 19, ['fabric' => 'Cotton', 'fit' => 'Regular', 'pattern' => 'Printed'], 88, true),
            $tee('Essentials Logo Tee', 'Adidas', 'Red', 25, null, ['fabric' => 'Cotton', 'fit' => 'Regular', 'pattern' => 'Printed'], 40),
            $tee('Graphic Street Tee', 'Puma', 'Green', 29, null, ['fabric' => 'Cotton', 'fit' => 'Loose', 'pattern' => 'Printed'], 15),
            $tee('Tech 2.0 Tee', 'Under Armour', 'Navy', 30, 24, ['fabric' => 'Polyester', 'fit' => 'Relaxed', 'pattern' => 'Solid', 'occasion' => 'Sports'], 52),
            $tee('Striped Cotton Tee', 'Reebok', 'White', 22, null, ['fabric' => 'Cotton', 'fit' => 'Regular', 'pattern' => 'Striped'], 9, false, [0, 2, 0, 1]),

            // Shirts
            [
                'name' => 'Classic Oxford Shirt', 'brand' => "Levi's", 'color' => 'Blue', 'category' => 'shirts', 'icon' => 'shirt',
                'price' => 59, 'sale' => 45, 'sizes' => self::CLOTHING_SIZES, 'stock' => [4, 7, 7, 3], 'sold' => 47, 'featured' => true,
                'attributes' => ['fabric' => 'Cotton', 'sleeve' => 'Long Sleeve', 'fit' => 'Regular', 'occasion' => 'Formal', 'pattern' => 'Solid'],
                'short' => 'A timeless button-down Oxford shirt for the office and the weekend.',
                'description' => 'Woven from soft Oxford cotton with a button-down collar and a regular fit. Dress it up with chinos or down with jeans.',
                'features' => ['100% Oxford cotton', 'Button-down collar', 'Regular fit', 'Chest pocket'],
                'specs' => ['Collar' => 'Button-down', 'Cuffs' => 'Single button', 'Care' => 'Machine wash 30°C'],
            ],
            [
                'name' => 'Classic Oxford Shirt', 'brand' => "Levi's", 'color' => 'White', 'category' => 'shirts', 'icon' => 'shirt',
                'price' => 59, 'sale' => null, 'sizes' => self::CLOTHING_SIZES, 'stock' => [5, 8, 6, 2], 'sold' => 33,
                'attributes' => ['fabric' => 'Cotton', 'sleeve' => 'Long Sleeve', 'fit' => 'Regular', 'occasion' => 'Formal', 'pattern' => 'Solid'],
                'short' => 'A timeless button-down Oxford shirt for the office and the weekend.',
                'description' => 'Woven from soft Oxford cotton with a button-down collar and a regular fit. Dress it up with chinos or down with jeans.',
                'features' => ['100% Oxford cotton', 'Button-down collar', 'Regular fit', 'Chest pocket'],
            ],
            [
                'name' => 'Linen Summer Shirt', 'brand' => "Levi's", 'color' => 'Beige', 'category' => 'shirts', 'icon' => 'shirt',
                'price' => 65, 'sale' => null, 'sizes' => self::CLOTHING_SIZES, 'stock' => [3, 5, 5, 2], 'sold' => 12,
                'attributes' => ['fabric' => 'Linen', 'sleeve' => 'Long Sleeve', 'fit' => 'Relaxed', 'occasion' => 'Casual', 'pattern' => 'Solid'],
                'short' => 'Light, airy linen shirt that keeps you cool on hot days.',
                'description' => 'Pure linen with a relaxed fit and a soft washed finish. Roll up the sleeves for a laid-back summer look.',
                'features' => ['Pure linen', 'Relaxed fit', 'Breathable for hot weather'],
            ],
            [
                'name' => 'Flannel Check Shirt', 'brand' => 'Converse', 'color' => 'Red', 'category' => 'shirts', 'icon' => 'shirt',
                'price' => 49, 'sale' => 39, 'sizes' => self::CLOTHING_SIZES, 'stock' => [2, 4, 4, 2], 'sold' => 21,
                'attributes' => ['fabric' => 'Cotton', 'sleeve' => 'Long Sleeve', 'fit' => 'Regular', 'occasion' => 'Casual', 'pattern' => 'Checked'],
                'short' => 'Warm brushed-cotton flannel in a classic check.',
                'description' => 'Brushed cotton flannel with a classic red check, two chest pockets and a regular fit.',
            ],

            // Shoes
            $shoe('Air Zoom Pegasus', 'Nike', 'Black', 'running', 130, 99, 'Sports', 150, true),
            $shoe('Air Zoom Pegasus', 'Nike', 'White', 'running', 130, null, 'Sports', 70),
            $shoe('Ultraboost Light', 'Adidas', 'White', 'running', 180, 149, 'Sports', 95, true),
            $shoe('Fresh Foam 1080', 'New Balance', 'Gray', 'running', 165, null, 'Sports', 38),
            $shoe('574 Core', 'New Balance', 'Navy', 'sneakers', 90, null, 'Casual', 60),
            $shoe('Chuck Taylor All Star', 'Converse', 'Black', 'sneakers', 65, null, 'Casual', 110, true),
            $shoe('Chuck Taylor All Star', 'Converse', 'Red', 'sneakers', 65, 52, 'Casual', 45),
            $shoe('Old Skool', 'Vans', 'Black', 'sneakers', 75, null, 'Casual', 80),
            $shoe('Air Jordan 1 Mid', 'Jordan', 'Red', 'sneakers', 125, null, 'Casual', 99, false, [0, 1, 2, 0, 0]),
            $shoe('Suede Classic', 'Puma', 'Pink', 'sneakers', 70, 56, 'Casual', 18),
            $shoe('Arizona Soft Footbed', 'Birkenstock', 'Brown', 'sandals', 110, null, 'Casual', 42),
            $shoe('Arizona Soft Footbed', 'Birkenstock', 'Black', 'sandals', 110, null, 'Casual', 27, false, [0, 0, 0, 0, 0]),
        ];
    }
}
