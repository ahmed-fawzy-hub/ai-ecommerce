<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    protected $table = 'atributes';

    //
    protected $fillable = [
        'name',
        'slug',
        'status',
    ];
    public function values()
    {
        return $this->hasMany(AttributeValue::class, 'atribute_id');
    }
}
