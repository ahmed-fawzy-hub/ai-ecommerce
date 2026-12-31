@extends('frontend.layouts.app')

@section('title', 'Thank You | ' . config('app.name', 'E-Commerce'))

@section('content')
    <section class="py-16">
        <div class="container mx-auto px-4 max-w-3xl">
            <div class="text-center mb-10">
                <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-green-100 flex items-center justify-center">
                    <i class="fa-solid fa-check text-4xl text-green-600"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-800 mb-2">Thank you for your order!</h1>
                <p class="text-gray-600">Your order <span class="font-bold text-gray-800">{{ $order->order_number }}</span> has been placed. A confirmation email was sent to {{ $order->shipping_email }}.</p>
            </div>

            <div class="border rounded p-6 mb-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                <div>
                    <h2 class="font-bold text-gray-800 mb-2">Delivery Address</h2>
                    <p>{{ $order->shipping_name }}</p>
                    <p class="text-gray-600">{{ $order->shippingAddressOneLine() }}</p>
                    <p class="text-gray-600">{{ $order->shipping_phone }}</p>
                </div>
                <div>
                    <h2 class="font-bold text-gray-800 mb-2">Order Details</h2>
                    <p>Date: {{ $order->created_at->format('M j, Y g:i A') }}</p>
                    <p>Payment: {{ $order->paymentMethodLabel() }}</p>
                    <p>Shipping: {{ $order->shippingMethodLabel() }}</p>
                    <p>Status: <span class="inline-block px-2 py-0.5 rounded {{ $order->statusBadgeClasses() }}">{{ $order->statusLabel() }}</span></p>
                </div>
            </div>

            <div class="border rounded overflow-hidden mb-8">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="text-left p-3">Product</th>
                            <th class="text-center p-3">Qty</th>
                            <th class="text-right p-3">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="p-3">
                                    {{ $item->product_name }}
                                    @if ($item->size)<span class="text-gray-500"> ({{ $item->size }})</span>@endif
                                </td>
                                <td class="p-3 text-center">{{ $item->quantity }}</td>
                                <td class="p-3 text-right">${{ number_format($item->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr><td colspan="2" class="p-3 text-right">Subtotal</td><td class="p-3 text-right">${{ number_format($order->subtotal, 2) }}</td></tr>
                        @if ((float) $order->discount > 0)
                            <tr class="text-green-700"><td colspan="2" class="p-3 text-right">Discount ({{ $order->coupon_code }})</td><td class="p-3 text-right">-${{ number_format($order->discount, 2) }}</td></tr>
                        @endif
                        <tr><td colspan="2" class="p-3 text-right">Shipping</td><td class="p-3 text-right">{{ (float) $order->shipping_cost > 0 ? '$' . number_format($order->shipping_cost, 2) : 'Free' }}</td></tr>
                        <tr class="font-bold text-lg"><td colspan="2" class="p-3 text-right">Total</td><td class="p-3 text-right text-primary">${{ number_format($order->grand_total, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <div class="text-center">
                <a href="{{ route('orders.show', $order) }}" class="inline-block border border-sky-800 text-sky-800 px-8 py-3 rounded hover:bg-sky-800 hover:text-white transition mr-2">View Order</a>
                <a href="{{ route('shop') }}" class="inline-block bg-sky-800 text-white px-8 py-3 rounded hover:bg-primary transition">Continue Shopping</a>
            </div>
        </div>
    </section>
@endsection
