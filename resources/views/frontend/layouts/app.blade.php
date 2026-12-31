<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', config('app.name', 'E-Commerce'))</title>

    <link href="{{ asset('assets/images/favicon.ico') }}" rel="shortcut icon" type="image/x-icon" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#0369a1',
                        secondary: '#075985',
                    },
                    container: {
                        center: true,
                        padding: '1rem',
                        screens: {
                            xl: '1200px',
                        },
                    }
                }
            }
        }
    </script>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.css" />
    <link rel="stylesheet" href="{{ asset('assets/css/custom.css') }}" />

    @stack('styles')
</head>
<body class="font-sans text-gray-600 antialiased">

    @include('frontend.partials.header')

    <main>
        @yield('content')
    </main>

    @include('frontend.partials.footer')

    <script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const $ = (id) => document.getElementById(id);

        const toggleUI = (btnId, menuId, overlayId = null) => {
            const btn = $(btnId);
            const menu = $(menuId);
            const overlay = overlayId ? $(overlayId) : null;

            if (!btn || !menu) return;

            const toggle = () => {
                menu.classList.toggle('-translate-x-full');
                menu.classList.toggle('hidden');
                if (overlay) overlay.classList.toggle('hidden');
            };

            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggle();
            });

            if (btnId === 'mobile-menu-btn' && $('close-menu-btn')) {
                $('close-menu-btn').addEventListener('click', toggle);
            }

            document.addEventListener('click', (e) => {
                if (!menu.contains(e.target) && !btn.contains(e.target)) {
                    menu.classList.add('-translate-x-full');
                    if (!overlayId) {
                        menu.classList.add('hidden');
                    }
                    if (overlay) overlay.classList.add('hidden');
                }
            });
        };

        toggleUI('mobile-menu-btn', 'mobile-sidebar', 'menu-overlay');
        toggleUI('mobile-avatar-button', 'avatar-submenu-mobile');

        const backToTopBtn = $('back-to-top');
        if (backToTopBtn) {
            window.addEventListener('scroll', () => {
                const isVisible = window.scrollY > 300;
                backToTopBtn.classList.toggle('hidden', !isVisible);
                backToTopBtn.classList.toggle('flex', isVisible);
            });

            backToTopBtn.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }
    });
    </script>

    @include('frontend.partials.wishlist-script')
    @include('frontend.partials.chatbot')
    @stack('scripts')
</body>
</html>
