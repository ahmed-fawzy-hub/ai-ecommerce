<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * The customer's own invoice. Other people's orders answer 404.
     */
    public function customer(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        return $this->render($order, forAdmin: false);
    }

    /**
     * Any order's invoice, for people who can open the admin panel.
     */
    public function admin(Request $request, Order $order): View
    {
        abort_unless($request->user()->canAccessPanel(Filament::getPanel('admin')), 403);

        return $this->render($order, forAdmin: true);
    }

    protected function render(Order $order, bool $forAdmin): View
    {
        return view('invoices.order', [
            'order' => $order->load(['items', 'shipment']),
            'store' => config('shop.store'),
            'forAdmin' => $forAdmin,
        ]);
    }
}
