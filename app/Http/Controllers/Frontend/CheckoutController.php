<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\Frontend\CheckoutService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (! CartItem::where('user_id', $request->user()->id)->exists()) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        return view('frontend.checkout.index', $this->checkoutService->getCheckoutData($request->user()));
    }

    public function store(PlaceOrderRequest $request): RedirectResponse
    {
        try {
            $order = $this->checkoutService->placeOrder($request->user(), $request->validated());
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($order->isAwaitingOnlinePayment()) {
            return redirect()->route('paypal.show', $order);
        }

        return redirect()->route('checkout.success', $order);
    }

    public function success(Request $request, Order $order): View|RedirectResponse
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        if ($order->isAwaitingOnlinePayment()) {
            return redirect()->route('paypal.show', $order);
        }

        return view('frontend.checkout.success', ['order' => $order->load('items')]);
    }
}
