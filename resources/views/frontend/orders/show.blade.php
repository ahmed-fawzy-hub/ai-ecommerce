@extends('frontend.layouts.app')

@section('title', 'Order ' . $order->order_number . ' | ' . config('app.name', 'E-Commerce'))

@php
    use App\Support\ImageUrl;

    // Progress steps shown above the order (a cancelled order shows a notice instead).
    $steps = ['pending' => 'Order Placed', 'processing' => 'Processing', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
    $currentStep = array_search($order->order_status, array_keys($steps), true);
@endphp

@section('content')
    <div class="relative bg-sky-700 text-white h-56 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h1 class="text-3xl md:text-4xl font-bold mb-2">Order {{ $order->order_number }}</h1>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li><a href="{{ route('orders.index') }}" class="hover:text-primary">My Orders</a></li>
                <li>/</li>
                <li class="text-primary">{{ $order->order_number }}</li>
            </ul>
        </div>
    </div>

    <section class="py-12">
        <div class="container mx-auto px-4 max-w-5xl">
            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3 mb-8">
                <p class="text-gray-600">Placed on {{ $order->created_at->format('F j, Y \a\t g:i A') }}</p>
                <div class="flex items-center gap-3">
                    <span class="inline-block px-3 py-1 rounded font-semibold text-sm {{ $order->statusBadgeClasses() }}">{{ $order->statusLabel() }}</span>
                    <a href="{{ route('orders.invoice', $order) }}" target="_blank" id="print-invoice" class="inline-block border border-sky-800 text-sky-800 px-4 py-1.5 rounded hover:bg-sky-800 hover:text-white transition text-sm"><i class="fa-solid fa-print mr-1"></i> Print Invoice</a>
                </div>
            </div>

            @if ($order->isAwaitingOnlinePayment())
                <div id="awaiting-payment" class="mb-8 px-4 py-4 rounded bg-yellow-50 border border-yellow-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-yellow-800">This order is waiting for your PayPal payment. We will start preparing it as soon as it is paid.</p>
                    <a href="{{ route('paypal.show', $order) }}" class="inline-block bg-sky-800 text-white px-5 py-2 rounded hover:bg-primary transition text-center">Pay Now</a>
                </div>
            @endif

            {{-- Progress --}}
            @if ($order->order_status === 'cancelled')
                <div class="mb-8 px-4 py-3 rounded bg-red-50 border border-red-200 text-red-800">This order was cancelled.</div>
            @elseif ($currentStep !== false)
                <ol id="order-progress" class="grid grid-cols-4 mb-10">
                    @foreach ($steps as $key => $label)
                        @php $done = $loop->index <= $currentStep; @endphp
                        <li class="text-center relative">
                            @unless ($loop->first)
                                <span class="absolute top-4 right-1/2 w-full h-1 {{ $done ? 'bg-primary' : 'bg-gray-200' }}"></span>
                            @endunless
                            <span class="relative z-10 mx-auto w-9 h-9 rounded-full flex items-center justify-center text-sm font-bold {{ $done ? 'bg-primary text-white' : 'bg-gray-200 text-gray-500' }}">
                                @if ($done)<i class="fa-solid fa-check"></i>@else{{ $loop->iteration }}@endif
                            </span>
                            <span class="block mt-2 text-xs md:text-sm {{ $done ? 'text-gray-800 font-semibold' : 'text-gray-400' }}">{{ $label }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8 text-sm">
                <div class="border rounded p-5">
                    <h2 class="font-bold text-gray-800 mb-2">Delivery Address</h2>
                    <p>{{ $order->shipping_name }}</p>
                    <p class="text-gray-600">{{ $order->shippingAddressOneLine() }}</p>
                    <p class="text-gray-600">{{ $order->shipping_phone }}</p>
                </div>
                <div class="border rounded p-5">
                    <h2 class="font-bold text-gray-800 mb-2">Payment</h2>
                    <p>{{ $order->paymentMethodLabel() }}</p>
                    <p class="text-gray-600">Status: {{ $order->paymentStatusLabel() }}</p>
                    @if ($order->paid_at)
                        <p class="text-gray-600">Paid on {{ $order->paid_at->format('M j, Y') }}</p>
                    @endif
                </div>
                <div class="border rounded p-5">
                    <h2 class="font-bold text-gray-800 mb-2">Shipping</h2>
                    <p>{{ $order->shippingMethodLabel() }}</p>
                    @if ($order->notes)
                        <p class="text-gray-600 mt-2"><span class="font-semibold">Notes:</span> {{ $order->notes }}</p>
                    @endif
                </div>
            </div>

            <div class="border rounded overflow-x-auto mb-8">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="text-left p-3">Product</th>
                            <th class="text-right p-3">Price</th>
                            <th class="text-center p-3">Qty</th>
                            <th class="text-right p-3">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($order->items as $item)
                            @php
                                $img = ImageUrl::make($item->image);
                                $productUrl = $item->product && $item->product->status ? route('product.detail', $item->product->slug) : null;
                            @endphp
                            <tr>
                                <td class="p-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-14 h-14 bg-gray-50 border rounded overflow-hidden flex-shrink-0">
                                            @if ($img)<img src="{{ $img }}" alt="{{ $item->product_name }}" class="w-full h-full object-cover">@endif
                                        </div>
                                        <div>
                                            @if ($productUrl)
                                                <a href="{{ $productUrl }}" class="font-semibold text-gray-800 hover:text-primary">{{ $item->product_name }}</a>
                                            @else
                                                <span class="font-semibold text-gray-800">{{ $item->product_name }}</span>
                                            @endif
                                            <p class="text-xs text-gray-500">
                                                @if ($item->size)Size: {{ $item->size }}@endif
                                                @if ($item->size && $item->color) · @endif
                                                @if ($item->color)Color: {{ $item->color }}@endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="p-3 text-right">${{ number_format($item->price, 2) }}</td>
                                <td class="p-3 text-center">{{ $item->quantity }}</td>
                                <td class="p-3 text-right font-semibold">${{ number_format($item->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50">
                        <tr><td colspan="3" class="p-3 text-right">Subtotal</td><td class="p-3 text-right">${{ number_format($order->subtotal, 2) }}</td></tr>
                        @if ((float) $order->discount > 0)
                            <tr class="text-green-700"><td colspan="3" class="p-3 text-right">Discount ({{ $order->coupon_code }})</td><td class="p-3 text-right">-${{ number_format($order->discount, 2) }}</td></tr>
                        @endif
                        <tr><td colspan="3" class="p-3 text-right">Shipping</td><td class="p-3 text-right">{{ (float) $order->shipping_cost > 0 ? '$' . number_format($order->shipping_cost, 2) : 'Free' }}</td></tr>
                        <tr class="font-bold text-lg"><td colspan="3" class="p-3 text-right">Total</td><td class="p-3 text-right text-primary">${{ number_format($order->grand_total, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 text-sm">
                @if ($order->shipment)
                    <div id="order-tracking" class="border rounded p-5">
                        <h2 class="font-bold text-gray-800 mb-3"><i class="fa-solid fa-truck-fast text-primary mr-1"></i> Shipment Tracking</h2>
                        <p><span class="text-gray-500">Courier:</span> {{ $order->shipment->courier_name }}</p>
                        <p><span class="text-gray-500">Tracking number:</span> <span class="font-semibold">{{ $order->shipment->tracking_number }}</span></p>
                        @if ($order->shipment->shipped_at)
                            <p><span class="text-gray-500">Shipped:</span> {{ $order->shipment->shipped_at->format('M j, Y') }}</p>
                        @endif
                        @if ($order->shipment->delivered_at)
                            <p><span class="text-gray-500">Delivered:</span> {{ $order->shipment->delivered_at->format('M j, Y') }}</p>
                        @endif
                        @if ($order->shipment->tracking_url)
                            <a href="{{ $order->shipment->tracking_url }}" target="_blank" rel="noopener noreferrer" class="inline-block mt-3 bg-sky-800 text-white px-4 py-2 rounded hover:bg-primary transition">Track Package</a>
                        @endif
                    </div>
                @endif

                @if ($order->statusHistories->isNotEmpty())
                    <div id="order-history" class="border rounded p-5">
                        <h2 class="font-bold text-gray-800 mb-3">Order History</h2>
                        <ol class="relative border-l border-gray-200 ml-2 space-y-4">
                            @foreach ($order->statusHistories as $history)
                                <li class="ml-4">
                                    <span class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full {{ $loop->first ? 'bg-primary' : 'bg-gray-300' }}"></span>
                                    <p class="font-semibold text-gray-800">{{ $history->statusLabel() }}</p>
                                    <p class="text-xs text-gray-500">{{ $history->created_at->format('M j, Y g:i A') }}</p>
                                    @if ($history->comment)
                                        <p class="text-gray-600 mt-1">{{ $history->comment }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endif
            </div>

            <a href="{{ route('orders.index') }}" class="inline-block text-sky-800 hover:underline"><i class="fa-solid fa-arrow-left mr-1"></i> Back to My Orders</a>
        </div>
    </section>
@endsection
