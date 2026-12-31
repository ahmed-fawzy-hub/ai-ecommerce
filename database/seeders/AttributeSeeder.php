<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Attribute;
use App\Models\AttributeValue;
use Illuminate\Support\Str;
class AttributeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        //
        $attributes = [
            'fabric' => ['Cotton', 'Polyester', 'Silk', 'Wool', 'Linen'],
            'sleeve' => ['Short Sleeve', 'Long Sleeve', '3/4 Sleeve', 'Sleeveless'],
            'fit' => ['Regular', 'Slim', 'Loose', 'Relaxed'],
            'occasion' => ['Casual', 'Formal', 'Party', 'Wedding', 'Sports'],
            'pattern' => ['Solid', 'Striped', 'Checked', 'Floral', 'Printed'],
            'color' => ['Red', 'Green', 'Blue', 'Yellow', 'Black', 'White', 'Pink', 'Purple', 'Orange', 'Brown', 'Gray', 'Multicolor'],
            'size' => ['S', 'M', 'L', 'XL', 'XXL'],
        ];
        foreach ($attributes as $key => $values) {
            $attribute = Attribute::create([
                'name' => $key,
                'slug' => Str::slug($key),
                'status' => 1,
            ]);
            foreach ($values as $value) {
                AttributeValue::create([
                    'atribute_id' => $attribute->id,
                    'value' => $value,
                ]);
            }
        }
    }
}
