<?php

use App\Http\Controllers\Frontend\AccountController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CategoryController;
use App\Http\Controllers\Frontend\ChatbotController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\InvoiceController;
use App\Http\Controllers\Frontend\LoginController;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Frontend\PasswordResetController;
use App\Http\Controllers\Frontend\PayPalController;
use App\Http\Controllers\Frontend\ProductController;
use App\Http\Controllers\Frontend\RegisterController;
use App\Http\Controllers\Frontend\WishlistController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/shop', [CategoryController::class, 'shop'])->name('shop');
Route::get('/category/{slug}', [CategoryController::class, 'listing'])
    ->where('slug', '[A-Za-z0-9-]+')
    ->name('category.listing');

Route::get('/product/{slug}', [ProductController::class, 'detail'])->name('product.detail');

Route::post('/chatbot/message', [ChatbotController::class, 'message'])->middleware('throttle:15,1')->name('chatbot.message');
Route::get('/chatbot/history', [ChatbotController::class, 'history'])->name('chatbot.history');
Route::delete('/chatbot', [ChatbotController::class, 'reset'])->name('chatbot.reset');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');

Route::get('/register', [RegisterController::class, 'register'])->name('register');
Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

Route::get('/login', [LoginController::class, 'login'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');

Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::delete('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
Route::delete('/cart/{itemKey}', [CartController::class, 'remove'])->name('cart.remove');

Route::middleware('auth')->group(function () {
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
    Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->whereNumber('product')->name('wishlist.destroy');

    Route::get('/my-account', [AccountController::class, 'index'])->name('account.index');
    Route::post('/my-account', [AccountController::class, 'update'])->name('account.update');
    Route::post('/my-account/password', [AccountController::class, 'changePassword'])->name('account.password');
    Route::post('/my-account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/my-account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete('/my-account/addresses/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::post('/my-account/addresses/{address}/default', [AccountController::class, 'makeDefaultAddress'])->name('account.addresses.default');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success/{order}', [CheckoutController::class, 'success'])->name('checkout.success');

    Route::get('/checkout/paypal/{order}', [PayPalController::class, 'show'])->name('paypal.show');
    Route::post('/checkout/paypal/{order}/create', [PayPalController::class, 'create'])->name('paypal.create');
    Route::post('/checkout/paypal/{order}/capture', [PayPalController::class, 'capture'])->name('paypal.capture');

    Route::get('/my-orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/my-orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('/my-orders/{order}/invoice', [InvoiceController::class, 'customer'])->name('orders.invoice');

    // Admin copy of the invoice (opened from the order page in the admin panel).
    Route::get('/admin-invoices/{order}', [InvoiceController::class, 'admin'])->name('admin.orders.invoice');
});
