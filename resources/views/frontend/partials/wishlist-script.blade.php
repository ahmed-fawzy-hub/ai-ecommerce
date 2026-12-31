{{-- Wishlist buttons script; included once per page. --}}
<script>
    window.wishlistConfig = {
        toggleUrl: @json(route('wishlist.toggle')),
        loginUrl: @json(route('login')),
    };
</script>
<script src="{{ asset('js/frontend/wishlist.js') }}"></script>
