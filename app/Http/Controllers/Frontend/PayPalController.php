<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Frontend\CheckoutService;
use App\Services\Frontend\PayPalService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayPalController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService,
        protected PayPalService $payPal,
    ) {}

    /**
     * The page with the PayPal buttons.
     */
    public function show(Request $request, Order $order): View|RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        if (! $order->isAwaitingOnlinePayment()) {
            return redirect()->route('orders.show', $order);
        }

        return view('frontend.checkout.paypal', [
            'order' => $order->load('items'),
            'clientId' => config('paypal.client_id'),
            'currency' => $this->payPal->currency(),
            'paypalAmount' => $this->payPal->amountFor($order),
            'configured' => $this->payPal->isConfigured(),
        ]);
    }

    /**
     * Called by the PayPal button: creates the PayPal order.
     */
    public function create(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        try {
            return response()->json(['status' => true, 'id' => $this->checkoutService->startPayPalPayment($order)]);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Called after the customer approves in PayPal: takes the money and completes the order.
     */
    public function capture(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOwner($request, $order);

        try {
            $order = $this->checkoutService->completePayPalPayment($order);
        } catch (Exception $e) {
            return response()->json(['status' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => true,
            'message' => 'Payment completed.',
            'redirect' => route('checkout.success', $order),
        ]);
    }

    protected function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
