<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\ProductImage;
use App\Models\Category;
use App\Models\ProductVariant;

class Product extends Model
{
    //
    protected $fillable = [
        'category_id',
        'brand_id',
        'product_family',
        'color',
        'name',
        'slug',
        'description',
        'short_description',
        'price',
        'sale_price',
        'sku',
        'stock',
        'image',
        'featured',
        'status',
        'views',
        'sales_count',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'key_features',
        'faqs',
        'specifications',
        'specs_source_url',
    ];

    protected function casts(): array
    {
        return [
            'key_features' => 'array',
            'faqs' => 'array',
            'specifications' => 'array',
        ];
    }
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
        });
    }
    public function images()
    {
        return $this->hasMany(ProductImage::class, 'product_id');
    }
    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }
    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }
    public function attributeValues()
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }
}
