<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    protected $fillable = ['name', 'code', 'description', 'cost', 'free_over', 'min_order', 'countries', 'status', 'is_default', 'position'];

    protected function casts(): array
    {
        return [
            'cost' => 'float',
            'free_over' => 'float',
            'min_order' => 'float',
            'countries' => 'array',
            'status' => 'boolean',
            'is_default' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Only one default method.
        static::saved(function (ShippingMethod $method) {
            if ($method->is_default) {
                static::whereKeyNot($method->id)->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', true)->orderBy('position')->orderBy('id');
    }

    /** Lower-cased country names, or [] when the method ships everywhere. */
    public function countryList(): array
    {
        return collect($this->countries ?? [])->map(fn ($c) => self::normalizeCountry((string) $c))->filter()->unique()->values()->all();
    }

    public function shipsTo(?string $country): bool
    {
        $countries = $this->countryList();

        return $countries === [] || ($country !== null && in_array(self::normalizeCountry($country), $countries, true));
    }

    public function isAvailableFor(float $amount, ?string $country): bool
    {
        return ($this->min_order === null || $amount >= $this->min_order) && $this->shipsTo($country);
    }

    public function costFor(float $amount): float
    {
        return $this->free_over !== null && $amount >= $this->free_over ? 0.0 : round((float) $this->cost, 2);
    }

    public static function normalizeCountry(string $country): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $country) ?? $country));
    }
}
