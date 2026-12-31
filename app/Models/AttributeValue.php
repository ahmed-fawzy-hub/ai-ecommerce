<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttributeValue extends Model
{
    protected $table = 'atribute_values';

    //
    protected $fillable = [
        'atribute_id',
        'value',
    ];
    public function attribute()
    {
        return $this->belongsTo(Attribute::class, 'atribute_id');
    }
    public function products()
    {
        return $this->belongsToMany(Product::class, 'attribute_value_product', 'attribute_value_id', 'product_id');
    }
}
