<?php

namespace App\Support;

use App\Models\ShippingMethod;
use Illuminate\Validation\Rules\In;

class Countries
{
    /** @return array<int, string> */
    public static function all(): array
    {
        return config('countries.list', []);
    }

    /** name => name, for <select> and Filament options. */
    public static function options(): array
    {
        return array_combine(self::all(), self::all());
    }

    public static function default(): string
    {
        $default = (string) config('countries.default');

        return in_array($default, self::all(), true) ? $default : (self::all()[0] ?? '');
    }

    /**
     * The country exactly as written in the list ("  egypt " -> "Egypt"), or null when it is not there.
     */
    public static function normalize(?string $country): ?string
    {
        $wanted = ShippingMethod::normalizeCountry((string) $country);

        foreach (self::all() as $name) {
            if (ShippingMethod::normalizeCountry($name) === $wanted) {
                return $name;
            }
        }

        return null;
    }

    public static function rule(): In
    {
        return new In(self::all());
    }
}
