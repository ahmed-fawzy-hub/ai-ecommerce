<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * The signed-in customer's orders, newest first.
     */
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest('id')
            ->paginate(10);

        return view('frontend.orders.index', compact('orders'));
    }

    /**
     * One order of the signed-in customer. Other people's orders answer 404.
     */
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $order->load(['items.product:id,slug,status', 'shipment', 'statusHistories']);

        return view('frontend.orders.show', compact('order'));
    }
}
