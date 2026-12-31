{{ ($category?->meta_title ?: ($category?->name ?? (filled($filters['q']) ? 'Search: ' . $filters['q'] : 'Shop'))) . ' | ' . config('app.name', 'E-Commerce') }}
