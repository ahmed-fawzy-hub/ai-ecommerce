<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\Product;

class ProductImage extends Model
{
    //
    protected $fillable = [
        'product_id',
        'image',
        'position',
        'alt_text',
        'status',
    ];
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
    
}
