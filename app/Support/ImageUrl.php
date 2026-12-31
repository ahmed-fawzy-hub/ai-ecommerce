<?php

namespace App\Support;

use Illuminate\Support\Str;

class ImageUrl
{
    /**
     * Turn a stored image path into a public URL (null when there is no image).
     */
    public static function make(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}
