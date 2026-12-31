@extends('frontend.layouts.app')

@section('title', 'My Wishlist | ' . config('app.name', 'E-Commerce'))

@section('content')
    <div class="relative bg-sky-700 text-white h-56 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h1 class="text-4xl font-bold mb-2">My Wishlist</h1>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Wishlist</li>
            </ul>
        </div>
    </div>

    <section class="py-12">
        <div class="container mx-auto px-4">
            <div id="wishlist-empty" class="text-center py-16 border rounded bg-gray-50 {{ $products->isEmpty() ? '' : 'hidden' }}">
                <i class="fa-regular fa-heart text-5xl text-gray-300 mb-4"></i>
                <h2 class="text-xl font-bold text-gray-800 mb-2">Your wishlist is empty</h2>
                <p class="text-gray-500 mb-6">Tap the heart on any product to save it here for later.</p>
                <a href="{{ route('shop') }}" class="inline-block bg-sky-800 text-white px-6 py-2 rounded hover:bg-primary transition">Browse Products</a>
            </div>

            @if ($products->isNotEmpty())
                <div id="wishlist-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 md:gap-6">
                    @foreach ($products as $product)
                        <div data-wishlist-item class="flex flex-col">
                            <x-product-card :product="$product" class="flex-1" />
                            <button type="button"
                                    data-wishlist-remove
                                    data-url="{{ route('wishlist.destroy', $product->id) }}"
                                    class="mt-2 text-sm text-red-500 hover:underline">
                                <i class="fa-regular fa-trash-can mr-1"></i> Remove
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
