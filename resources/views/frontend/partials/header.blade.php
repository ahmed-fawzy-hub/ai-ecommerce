<header class="hidden lg:block bg-white shadow-sm sticky top-0 z-50">
    <div class="container mx-auto py-4">
        <div class="flex justify-between items-center">
            <div class="w-1/4">
                <a href="{{ url('/') }}">
                    <img src="{{ asset('assets/images/logo.svg') }}" alt="{{ config('app.name') }}" class="max-w-[200px]" />
                </a>
            </div>

            <div class="w-1/2 flex justify-center">
                <nav>
                    <ul class="flex space-x-8 font-medium text-gray-700">
                        <li><a href="{{ url('/') }}" class="hover:text-primary transition">Home</a></li>
                        <li><a href="{{ route('shop') }}" class="hover:text-primary transition {{ request()->routeIs('shop') ? 'text-primary' : '' }}">Shop</a></li>
                        @if (! empty($navCategories) && $navCategories->isNotEmpty())
                            <li class="relative group">
                                <button type="button" class="hover:text-primary transition {{ request()->routeIs('category.listing') ? 'text-primary' : '' }}">
                                    Categories <i class="fa-solid fa-chevron-down text-xs ml-1"></i>
                                </button>
                                <div class="absolute left-0 top-full pt-3 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                                    <ul class="bg-white border shadow-lg rounded w-56 py-2">
                                        @foreach ($navCategories as $navCategory)
                                            <li>
                                                <a href="{{ route('category.listing', $navCategory->slug) }}" class="block px-4 py-2 hover:bg-gray-100 font-medium">{{ $navCategory->name }}</a>
                                                @foreach ($navCategory->children as $navChild)
                                                    <a href="{{ route('category.listing', $navChild->slug) }}" class="block pl-8 pr-4 py-1.5 text-sm text-gray-500 hover:bg-gray-100 hover:text-primary">{{ $navChild->name }}</a>
                                                @endforeach
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </li>
                        @endif
                        <li><a href="{{ route('cart.index') }}" class="hover:text-primary transition">Cart</a></li>
                        <li><a href="{{ route('wishlist.index') }}" class="hover:text-primary transition {{ request()->routeIs('wishlist.*') ? 'text-primary' : '' }}">Wishlist</a></li>
                        <li><a href="#" class="hover:text-primary transition">Contact</a></li>
                    </ul>
                </nav>
            </div>

            <div class="w-1/4 flex justify-end items-center space-x-6">
                <div class="relative group">
                    <button type="button" class="text-2xl hover:text-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                    <div class="absolute right-0 mt-2 w-64 bg-white border shadow-lg p-3 rounded opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50">
                        <form class="flex" action="{{ route('shop') }}" method="GET">
                            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search..." class="w-full border p-2 text-sm outline-none focus:border-primary" />
                            <button type="submit" class="p-2 text-primary"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </form>
                    </div>
                </div>

                <a href="{{ route('wishlist.index') }}" class="text-2xl hover:text-primary relative" aria-label="Wishlist">
                    <i class="fa-regular fa-heart"></i>
                    <span data-wishlist-count class="absolute -top-2 -right-2 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center {{ ($wishlistCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $wishlistCount ?? 0 }}</span>
                </a>

                <a href="{{ route('cart.index') }}" class="text-2xl hover:text-primary relative" aria-label="Shopping Cart">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span data-cart-count class="absolute -top-2 -right-2 bg-primary text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">
                        {{ $cartCount ?? 0 }}
                    </span>
                </a>

                <div class="relative group">
                    <button type="button" class="text-2xl hover:text-primary" aria-label="User menu">
                        <i class="fa-regular fa-user"></i>
                    </button>
                    <ul class="absolute right-0 mt-2 w-44 bg-white border shadow-lg py-2 rounded opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-50">
                        @guest
                            <li>
                                <a href="{{ route('register') }}" class="block px-4 py-2 hover:bg-gray-100 text-sm {{ request()->routeIs('register') ? 'text-primary font-semibold' : '' }}">
                                    Register
                                </a>
                            </li>
                            <li>
                                <a href="{{ Route::has('login') ? route('login') : '#' }}" class="block px-4 py-2 hover:bg-gray-100 text-sm">
                                    Sign In
                                </a>
                            </li>
                        @else
                            <li class="px-4 py-2 text-xs text-gray-500 border-b border-gray-100 truncate">
                                {{ auth()->user()->name }}
                            </li>
                            <li><a href="{{ route('account.index') }}" class="block px-4 py-2 hover:bg-gray-100 text-sm {{ request()->routeIs('account.*') ? 'text-primary font-semibold' : '' }}">My Account</a></li>
                            <li><a href="{{ route('orders.index') }}" class="block px-4 py-2 hover:bg-gray-100 text-sm {{ request()->routeIs('orders.*') ? 'text-primary font-semibold' : '' }}">My Orders</a></li>
                            <li>
                                @if (Route::has('logout'))
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="block w-full text-left px-4 py-2 hover:bg-gray-100 text-sm cursor-pointer">Sign Out</button>
                                    </form>
                                @else
                                    <a href="#" class="block px-4 py-2 hover:bg-gray-100 text-sm">Sign Out</a>
                                @endif
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </div>
    </div>
</header>

<header class="lg:hidden bg-white shadow-sm sticky top-0 z-50">
    <div class="container mx-auto px-4 py-4">
        <div class="flex justify-between items-center mb-4">
            <button id="mobile-menu-btn" type="button" class="text-2xl focus:outline-none">
                <i class="fa-solid fa-bars"></i>
            </button>

            <a href="{{ url('/') }}">
                <img src="{{ asset('assets/images/logo.svg') }}" alt="{{ config('app.name') }}" class="max-w-[120px]" />
            </a>

            <div class="flex items-center space-x-5">
                <a href="{{ route('wishlist.index') }}" class="text-xl hover:text-primary relative" aria-label="Wishlist">
                    <i class="fa-regular fa-heart"></i>
                    <span data-wishlist-count class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] rounded-full w-4 h-4 flex items-center justify-center {{ ($wishlistCount ?? 0) > 0 ? '' : 'hidden' }}">{{ $wishlistCount ?? 0 }}</span>
                </a>

                <a href="{{ route('cart.index') }}" class="text-xl hover:text-primary relative" aria-label="Shopping Cart">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span data-cart-count class="absolute -top-2 -right-2 bg-primary text-white text-[10px] rounded-full w-4 h-4 flex items-center justify-center">
                        {{ $cartCount ?? 0 }}
                    </span>
                </a>

                <div class="relative">
                    <button id="mobile-avatar-button" type="button" class="text-xl hover:text-primary focus:outline-none" aria-label="User menu">
                        <i class="fa-regular fa-user"></i>
                    </button>

                    <ul id="avatar-submenu-mobile" class="absolute right-0 mt-3 w-44 bg-white border border-gray-100 shadow-xl py-2 rounded-lg hidden z-[100]">
                        @guest
                            <li>
                                <a href="{{ route('register') }}" class="block px-4 py-2 hover:bg-gray-100 text-sm font-semibold {{ request()->routeIs('register') ? 'text-primary' : 'text-gray-700' }}">
                                    Register
                                </a>
                            </li>
                            <li class="border-t border-gray-50 mt-1">
                                <a href="{{ Route::has('login') ? route('login') : '#' }}" class="block px-4 py-2 hover:bg-gray-100 text-sm font-bold text-primary">
                                    Sign In
                                </a>
                            </li>
                        @else
                            <li class="px-4 py-2 text-xs text-gray-500 border-b border-gray-100 truncate">
                                {{ auth()->user()->name }}
                            </li>
                            <li><a href="{{ route('account.index') }}" class="block px-4 py-2 hover:bg-gray-100 text-sm text-gray-700">My Account</a></li>
                            <li><a href="{{ route('orders.index') }}" class="block px-4 py-2 hover:bg-gray-100 text-sm text-gray-700">My Orders</a></li>
                            <li>
                                @if (Route::has('logout'))
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="block w-full text-left px-4 py-2 hover:bg-gray-100 text-sm text-gray-700 cursor-pointer">Sign Out</button>
                                    </form>
                                @else
                                    <a href="#" class="block px-4 py-2 hover:bg-gray-100 text-sm text-gray-700">Sign Out</a>
                                @endif
                            </li>
                        @endguest
                    </ul>
                </div>
            </div>
        </div>

        <div class="pb-2">
            <form action="{{ route('shop') }}" method="GET" class="relative">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search for products..."
                       class="w-full bg-gray-100 border-none px-4 py-2.5 rounded-lg text-sm focus:ring-2 focus:ring-primary focus:bg-white transition-all outline-none">
                <button type="submit" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>
    </div>
</header>

<div id="mobile-sidebar" class="fixed inset-y-0 left-0 w-64 bg-white shadow-2xl transform -translate-x-full transition-transform duration-300 z-[60]">
    <div class="p-4 flex justify-between items-center border-b">
        <span class="font-bold text-lg">Menu</span>
        <button id="close-menu-btn" type="button" class="text-xl"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <nav class="p-4">
        <ul class="space-y-4">
            <li><a href="{{ url('/') }}" class="block hover:text-primary">Home</a></li>
            <li><a href="{{ route('shop') }}" class="block hover:text-primary">Shop</a></li>
            @if (! empty($navCategories) && $navCategories->isNotEmpty())
                @foreach ($navCategories as $navCategory)
                    <li><a href="{{ route('category.listing', $navCategory->slug) }}" class="block pl-3 text-sm hover:text-primary">{{ $navCategory->name }}</a></li>
                @endforeach
            @endif
            <li><a href="{{ route('cart.index') }}" class="block hover:text-primary">Cart</a></li>
            <li><a href="{{ route('wishlist.index') }}" class="block hover:text-primary">Wishlist</a></li>
            <li><a href="#" class="block hover:text-primary">Contact</a></li>
            @guest
                <li><a href="{{ route('register') }}" class="block hover:text-primary font-medium text-primary">Register</a></li>
                <li><a href="{{ Route::has('login') ? route('login') : '#' }}" class="block hover:text-primary font-medium">Sign In</a></li>
            @else
                <li class="pt-2 border-t border-gray-100 text-xs text-gray-500 truncate">{{ auth()->user()->name }}</li>
                <li><a href="{{ route('account.index') }}" class="block hover:text-primary">My Account</a></li>
                <li><a href="{{ route('orders.index') }}" class="block hover:text-primary">My Orders</a></li>
                <li>
                    @if (Route::has('logout'))
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="block w-full text-left hover:text-primary cursor-pointer">Sign Out</button>
                        </form>
                    @else
                        <a href="#" class="block hover:text-primary">Sign Out</a>
                    @endif
                </li>
            @endguest
        </ul>
    </nav>
</div>
<div id="menu-overlay" class="fixed inset-0 bg-black bg-opacity-50 hidden z-[55]"></div>
