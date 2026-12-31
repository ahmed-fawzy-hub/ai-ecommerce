<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ShippingMethod extends Model
{
    protected $fillable = ['name', 'code', 'description', 'cost', 'rates', 'free_over', 'min_order', 'countries', 'status', 'is_default', 'position'];

    protected function casts(): array
    {
        return [
            'cost' => 'float',
            'free_over' => 'float',
            'min_order' => 'float',
            'rates' => 'array',
            'countries' => 'array',
            'status' => 'boolean',
            'is_default' => 'boolean',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Keep tiers clean and sorted by "from", so the right one is easy to find.
        static::saving(function (ShippingMethod $method) {
            $method->rates = self::cleanRates($method->rates) ?: null;
        });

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

    /**
     * Cost for an order worth $amount: free over "free_over"; otherwise the tier whose "from" is the highest one
     * not above the amount; below the first tier (or without tiers) the single shipping cost.
     */
    public function costFor(float $amount): float
    {
        if ($this->free_over !== null && $amount >= $this->free_over) {
            return 0.0;
        }

        $cost = (float) $this->cost;
        foreach ($this->tiers() as $tier) {
            if ($amount >= $tier['from']) {
                $cost = $tier['cost'];
            }
        }

        return round($cost, 2);
    }

    /** @return array<int, array{from: float, cost: float}> sorted by "from" */
    public function tiers(): array
    {
        return self::cleanRates($this->rates);
    }

    /** Lowest order amount that ships for free, or null. */
    public function freeFrom(): ?float
    {
        $candidates = $this->free_over !== null ? [(float) $this->free_over] : [];
        foreach ($this->tiers() as $tier) {
            if ($tier['cost'] <= 0) {
                $candidates[] = $tier['from'];
                break; // tiers are sorted
            }
        }
        if ($this->tiers() === [] && $this->free_over === null && (float) $this->cost <= 0) {
            $candidates[] = 0.0;
        }

        return $candidates ? min($candidates) : null;
    }

    /** "$0+: $8.00, $50+: $5.00, $100+: Free" for the admin table and the chatbot. */
    public function tiersSummary(): string
    {
        return collect($this->tiers())->map(fn ($t) => '$' . number_format($t['from'], 2) . '+: ' . ($t['cost'] <= 0 ? 'Free' : '$' . number_format($t['cost'], 2)))->implode(', ');
    }

    /** Repeater rows -> sorted [{from, cost}], dropping empty rows and repeated "from" values (the last one wins). */
    public static function cleanRates(mixed $rates): array
    {
        $clean = [];
        foreach (is_array($rates) ? $rates : [] as $row) {
            if (! is_array($row) || ! is_numeric($row['from'] ?? null) || ! is_numeric($row['cost'] ?? null)) {
                continue;
            }
            $from = round(max(0, (float) $row['from']), 2);
            $clean[(string) $from] = ['from' => $from, 'cost' => round(max(0, (float) $row['cost']), 2)];
        }
        usort($clean, fn ($a, $b) => $a['from'] <=> $b['from']);

        return array_values($clean);
    }

    public static function normalizeCountry(string $country): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $country) ?? $country));
    }
}
