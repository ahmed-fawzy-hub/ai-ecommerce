@extends('frontend.layouts.app')

@section('title', 'My Orders | ' . config('app.name', 'E-Commerce'))

@section('content')
    <div class="relative bg-sky-700 text-white h-56 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h1 class="text-4xl font-bold mb-2">My Orders</h1>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">My Orders</li>
            </ul>
        </div>
    </div>

    <section class="py-12">
        <div class="container mx-auto px-4">
            @if ($orders->isEmpty())
                <div id="orders-empty" class="text-center py-16 border rounded bg-gray-50">
                    <i class="fa-solid fa-bag-shopping text-5xl text-gray-300 mb-4"></i>
                    <h2 class="text-xl font-bold text-gray-800 mb-2">You haven't placed any orders yet</h2>
                    <p class="text-gray-500 mb-6">When you place an order, it will show up here.</p>
                    <a href="{{ route('shop') }}" class="inline-block bg-sky-800 text-white px-6 py-2 rounded hover:bg-primary transition">Start Shopping</a>
                </div>
            @else
                <div class="overflow-x-auto border rounded">
                    <table class="w-full text-sm cart-table">
                        <thead class="bg-gray-100 border-b">
                            <tr>
                                <th class="py-3 px-4 text-left font-bold text-gray-700">Order #</th>
                                <th class="py-3 px-4 text-left font-bold text-gray-700">Date</th>
                                <th class="py-3 px-4 text-left font-bold text-gray-700">Items</th>
                                <th class="py-3 px-4 text-left font-bold text-gray-700">Total</th>
                                <th class="py-3 px-4 text-left font-bold text-gray-700">Payment</th>
                                <th class="py-3 px-4 text-left font-bold text-gray-700">Status</th>
                                <th class="py-3 px-4 text-left font-bold text-gray-700"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($orders as $order)
                                <tr>
                                    <td class="py-3 px-4 font-semibold text-gray-800" data-label="Order #">{{ $order->order_number }}</td>
                                    <td class="py-3 px-4" data-label="Date">{{ $order->created_at->format('M j, Y') }}</td>
                                    <td class="py-3 px-4" data-label="Items">{{ $order->items_count }}</td>
                                    <td class="py-3 px-4 font-bold text-primary" data-label="Total">${{ number_format($order->grand_total, 2) }}</td>
                                    <td class="py-3 px-4" data-label="Payment">
                                        {{ $order->paymentMethodLabel() }}
                                        <span class="block text-xs text-gray-500">{{ $order->paymentStatusLabel() }}</span>
                                    </td>
                                    <td class="py-3 px-4" data-label="Status">
                                        <span class="inline-block px-2 py-1 rounded text-xs font-semibold {{ $order->statusBadgeClasses() }}">{{ $order->statusLabel() }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right" data-label="">
                                        @if ($order->isAwaitingOnlinePayment())
                                            <a href="{{ route('paypal.show', $order) }}" class="inline-block bg-sky-800 text-white px-4 py-1.5 rounded hover:bg-primary transition mb-1">Pay Now</a>
                                        @endif
                                        <a href="{{ route('orders.show', $order) }}" class="inline-block border border-sky-800 text-sky-800 px-4 py-1.5 rounded hover:bg-sky-800 hover:text-white transition">View Order</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-8">
                    {{ $orders->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
