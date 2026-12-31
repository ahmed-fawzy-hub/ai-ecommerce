<?php

namespace App\Providers;

use App\Models\Category;
use App\Services\Frontend\CartService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\Frontend\WishlistService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Behind a host or proxy that ends HTTPS, still build https:// links (assets, PayPal and reset links).
        if (str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        View::composer('*', function ($view): void {
            
            if (! array_key_exists('cartCount', $view->getData())) {
                $view->with('cartCount', app(CartService::class)->getCartCount());
            }
        });

        // Category menu in the header: top-level categories with their direct children.
        View::composer('frontend.partials.header', function ($view): void {
            $navCategories = Category::active()
                ->whereNull('parent_id')
                ->orderBy('position')
                ->with(['children' => fn ($query) => $query->where('status', true)->orderBy('position')])
                ->get(['id', 'name', 'slug']);

            $view->with('navCategories', $navCategories);
            $view->with('wishlistCount', app(\App\Services\Frontend\WishlistService::class)->count());
        });
    }
}
