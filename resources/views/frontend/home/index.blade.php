@extends('frontend.layouts.app')

@section('title', config('app.name', 'E-Commerce') . ' | Home')

@php
    use App\Support\ImageUrl;

    $productSections = [
        ['id' => 'featured-products', 'title' => 'Featured Products', 'products' => $featuredProducts],
        ['id' => 'new-arrivals', 'title' => 'New Arrivals', 'products' => $newProducts],
        ['id' => 'best-sellers', 'title' => 'Best Sellers', 'products' => $bestSellers],
    ];
@endphp

@section('content')
    {{-- Hero slider --}}
    @if ($sliderBanners->isNotEmpty())
        <section class="home-slider swiper relative">
            <div class="swiper-wrapper">
                @foreach ($sliderBanners as $banner)
                    <div class="swiper-slide">
                        <a href="{{ $banner->link ?: route('shop') }}" class="block relative">
                            <img src="{{ ImageUrl::make($banner->image) }}" alt="{{ $banner->title ?: 'Banner' }}" class="w-full h-[260px] md:h-[460px] object-cover">
                            @if ($banner->title)
                                <div class="absolute inset-0 bg-black/30 flex items-center">
                                    <div class="container mx-auto px-4">
                                        <h2 class="text-white text-3xl md:text-5xl font-bold max-w-xl">{{ $banner->title }}</h2>
                                        <span class="inline-block mt-6 bg-primary text-white px-6 py-3 rounded">Shop Now</span>
                                    </div>
                                </div>
                            @endif
                        </a>
                    </div>
                @endforeach
            </div>
            <div class="swiper-pagination"></div>
            <div class="swiper-button-prev !text-white"></div>
            <div class="swiper-button-next !text-white"></div>
        </section>
    @else
        <section class="relative bg-sky-800 text-white bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
            <div class="absolute inset-0 bg-black/50"></div>
            <div class="relative container mx-auto px-4 py-24 text-center">
                <h1 class="text-4xl md:text-5xl font-bold mb-4">Shop Smarter</h1>
                <p class="text-lg text-gray-200 mb-8">Discover our latest products at the best prices.</p>
                <a href="{{ route('shop') }}" class="inline-block bg-primary hover:bg-sky-600 text-white px-8 py-3 rounded transition">Shop Now</a>
            </div>
        </section>
    @endif

    {{-- Store features --}}
    <section class="border-b">
        <div class="container mx-auto px-4 py-8 grid grid-cols-2 md:grid-cols-4 gap-6 text-center">
            <div><i class="fa-solid fa-truck-fast text-3xl text-primary mb-2"></i><p class="font-semibold text-gray-800">Fast Delivery</p></div>
            <div><i class="fa-solid fa-rotate-left text-3xl text-primary mb-2"></i><p class="font-semibold text-gray-800">Easy Returns</p></div>
            <div><i class="fa-solid fa-shield-halved text-3xl text-primary mb-2"></i><p class="font-semibold text-gray-800">Secure Payment</p></div>
            <div><i class="fa-solid fa-headset text-3xl text-primary mb-2"></i><p class="font-semibold text-gray-800">24/7 Support</p></div>
        </div>
    </section>

    {{-- Categories --}}
    @if ($categories->isNotEmpty())
        <section id="home-categories" class="py-14">
            <div class="container mx-auto px-4">
                <h2 class="text-2xl md:text-3xl font-bold text-gray-800 text-center mb-8">Shop by Category</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @foreach ($categories as $category)
                        @php $categoryImage = ImageUrl::make($category->image); @endphp
                        <a href="{{ route('category.listing', $category->slug) }}" class="group block text-center bg-gray-50 border rounded-lg p-4 hover:shadow-md hover:border-primary transition">
                            <div class="w-20 h-20 mx-auto mb-3 rounded-full overflow-hidden bg-white flex items-center justify-center">
                                @if ($categoryImage)
                                    <img src="{{ $categoryImage }}" alt="{{ $category->name }}" class="w-full h-full object-cover">
                                @else
                                    <i class="fa-solid fa-tags text-2xl text-primary"></i>
                                @endif
                            </div>
                            <span class="font-semibold text-gray-700 group-hover:text-primary">{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Grid banners --}}
    @if ($gridBanners->isNotEmpty())
        <section class="pb-14">
            <div class="container mx-auto px-4 grid grid-cols-1 md:grid-cols-{{ min($gridBanners->count(), 3) }} gap-6">
                @foreach ($gridBanners as $banner)
                    <a href="{{ $banner->link ?: route('shop') }}" class="relative block rounded-lg overflow-hidden group">
                        <img src="{{ ImageUrl::make($banner->image) }}" alt="{{ $banner->title ?: 'Banner' }}" class="w-full h-56 object-cover group-hover:scale-105 transition duration-300">
                        @if ($banner->title)
                            <span class="absolute bottom-4 left-4 bg-white/90 text-gray-800 font-semibold px-4 py-2 rounded">{{ $banner->title }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Product sections --}}
    @foreach ($productSections as $section)
        @continue($section['products']->isEmpty())
        <section id="{{ $section['id'] }}" class="py-12 {{ $loop->even ? 'bg-gray-50' : '' }}">
            <div class="container mx-auto px-4">
                <div class="flex justify-between items-end mb-8">
                    <h2 class="text-2xl md:text-3xl font-bold text-gray-800">{{ $section['title'] }}</h2>
                    <a href="{{ route('shop') }}" class="text-primary hover:underline text-sm font-medium">View All <i class="fa-solid fa-arrow-right ml-1"></i></a>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
                    @foreach ($section['products'] as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach

    @if ($newProducts->isEmpty())
        <section class="py-16 text-center text-gray-500">
            <p>No products available yet. Please check back soon.</p>
        </section>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.Swiper && document.querySelector('.home-slider')) {
                new Swiper('.home-slider', {
                    loop: {{ $sliderBanners->count() > 1 ? 'true' : 'false' }},
                    autoplay: { delay: 5000, disableOnInteraction: false },
                    pagination: { el: '.home-slider .swiper-pagination', clickable: true },
                    navigation: { nextEl: '.home-slider .swiper-button-next', prevEl: '.home-slider .swiper-button-prev' },
                });
            }
        });
    </script>
@endpush
