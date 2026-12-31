<?php

namespace App\Services\Frontend;

use App\Models\ShippingMethod;
use Illuminate\Database\Eloquent\Collection;

/**
 * Shipping methods managed in the admin panel (Shipping Methods).
 */
class ShippingService
{
    /**
     * Active methods, read fresh each time (a handful of rows) so a long-lived service never shows old prices.
     *
     * @return Collection<int, ShippingMethod>
     */
    public function methods(): Collection
    {
        return ShippingMethod::active()->get();
    }

    /**
     * Methods with their cost for an order worth $amount (after discount).
     * With $country, only methods that ship there; without it, every method (the page filters by country).
     *
     * @return array<string, array{label: string, description: string|null, free_over: float|null, min_order: float|null, countries: array<int, string>, cost: float, is_free: bool, available: bool}>
     */
    public function options(float $amount, ?string $country = null, bool $onlyAvailable = false): array
    {
        $options = [];

        $methods = $this->methods();

        foreach ($methods as $method) {
            $available = $country === null
                ? ($method->min_order === null || $amount >= $method->min_order)
                : $method->isAvailableFor($amount, $country);

            if ($onlyAvailable && ! $available) {
                continue;
            }

            $cost = $method->costFor($amount);

            $options[$method->code] = [
                'label' => $method->name,
                'description' => $method->description,
                'free_over' => $method->free_over,
                'free_from' => $method->freeFrom(),
                'tiers' => $method->tiers(),
                'min_order' => $method->min_order,
                'countries' => $method->countryList(),
                'country_names' => array_values(array_filter((array) $method->countries)),
                'cost' => $cost,
                'is_free' => $cost <= 0,
                'available' => $available,
            ];
        }

        return $options;
    }

    public function defaultCode(array $options): ?string
    {
        $default = ShippingMethod::where('status', true)->where('is_default', true)->value('code');

        return $default && isset($options[$default]) ? $default : array_key_first($options);
    }

    /** Lowest "free over" amount, for the "add $X more for free shipping" message. */
    public function freeThreshold(): ?float
    {
        // Free from $0 means it is always free: no "add $X more" message.
        $min = $this->methods()->map(fn (ShippingMethod $m) => $m->freeFrom())->filter(fn ($v) => $v !== null && $v > 0)->min();

        return $min === null ? null : (float) $min;
    }

    public function label(string $code): string
    {
        return ShippingMethod::where('code', $code)->value('name') ?? ucfirst(str_replace('_', ' ', $code));
    }
}
