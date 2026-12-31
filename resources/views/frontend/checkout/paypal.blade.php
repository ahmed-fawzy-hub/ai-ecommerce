@extends('frontend.layouts.app')

@section('title', 'Pay with PayPal | ' . config('app.name', 'E-Commerce'))

@section('content')
    <section class="py-16">
        <div class="container mx-auto px-4 max-w-xl">
            <div class="border rounded-lg p-8 text-center">
                <i class="fa-brands fa-paypal text-5xl text-sky-700 mb-4"></i>
                <h1 class="text-2xl font-bold text-gray-800 mb-2">Complete your payment</h1>
                <p class="text-gray-600 mb-6">Order <span class="font-semibold text-gray-800">{{ $order->order_number }}</span> is waiting for payment.</p>

                <div class="bg-gray-50 border rounded p-4 mb-6 text-left text-sm space-y-2">
                    @foreach ($order->items as $item)
                        <div class="flex justify-between">
                            <span>{{ $item->product_name }}@if ($item->size) ({{ $item->size }})@endif × {{ $item->quantity }}</span>
                            <span>${{ number_format($item->total, 2) }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between border-t pt-2 font-bold text-base">
                        <span>Total</span>
                        <span class="text-primary">${{ number_format($order->grand_total, 2) }}</span>
                    </div>
                    @if ($currency !== 'USD' || (float) config('paypal.exchange_rate', 1) !== 1.0)
                        <p class="text-xs text-gray-500">PayPal will charge {{ $paypalAmount }} {{ $currency }}.</p>
                    @endif
                </div>

                <div id="paypal-message" class="hidden mb-4 px-4 py-3 rounded text-sm" role="status" aria-live="polite"></div>

                @if ($configured)
                    <div id="paypal-buttons" class="max-w-sm mx-auto"></div>
                @else
                    <div class="px-4 py-3 rounded bg-yellow-100 text-yellow-800 text-sm">PayPal payments are not available right now. Please contact us or try again later.</div>
                @endif

                <a href="{{ route('orders.show', $order) }}" class="inline-block mt-6 text-sm text-gray-500 hover:text-primary">Pay later — view this order</a>
            </div>
        </div>
    </section>
@endsection

@if ($configured)
    @push('scripts')
        <script src="https://www.paypal.com/sdk/js?client-id={{ urlencode($clientId) }}&currency={{ $currency }}&intent=capture" data-sdk-integration-source="button-factory"></script>
        <script>
            (function () {
                const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const box = document.getElementById('paypal-message');

                const show = (text, isError) => {
                    box.textContent = text;
                    box.className = 'mb-4 px-4 py-3 rounded text-sm ' + (isError ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800');
                };

                const post = async (url) => {
                    const response = await fetch(url, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || data.status === false) {
                        throw new Error(data.message || 'Something went wrong. Please try again.');
                    }
                    return data;
                };

                if (!window.paypal) {
                    show('PayPal could not be loaded. Please check your connection and reload the page.', true);
                    return;
                }

                paypal.Buttons({
                    style: { layout: 'vertical', shape: 'rect', label: 'pay' },

                    createOrder: async () => {
                        try {
                            const data = await post(@json(route('paypal.create', $order)));
                            return data.id;
                        } catch (error) {
                            show(error.message, true);
                            throw error;
                        }
                    },

                    onApprove: async () => {
                        show('Confirming your payment, please wait...', false);
                        try {
                            const data = await post(@json(route('paypal.capture', $order)));
                            show(data.message, false);
                            window.location.href = data.redirect;
                        } catch (error) {
                            show(error.message, true);
                        }
                    },

                    onCancel: () => show('Payment cancelled. You can try again whenever you are ready.', true),
                    onError: () => show('PayPal reported an error. Please try again.', true),
                }).render('#paypal-buttons');
            })();
        </script>
    @endpush
@endif
