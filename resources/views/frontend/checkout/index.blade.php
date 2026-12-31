@extends('frontend.layouts.app')

@section('title', 'Checkout | ' . config('app.name', 'E-Commerce'))

@php
    use App\Models\Order;
    use App\Support\ImageUrl;

    $selectedAddress = old('address_id', $addresses->first()?->id ?? 'new');
    $selectedShipping = old('shipping_method', $defaultShipping);
    $inputClass = 'w-full border p-3 rounded focus:outline-none focus:border-primary';
@endphp

@section('content')
    <div class="relative bg-sky-700 text-white h-56 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h1 class="text-4xl font-bold mb-2">Checkout</h1>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li><a href="{{ route('cart.index') }}" class="hover:text-primary">Cart</a></li>
                <li>/</li>
                <li class="text-primary">Checkout</li>
            </ul>
        </div>
    </div>

    <section class="py-12">
        <div class="container mx-auto px-4">
            @if (session('error'))
                <div id="checkout-error" class="mb-6 px-4 py-3 rounded bg-red-100 text-red-800">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 px-4 py-3 rounded bg-red-100 text-red-800">
                    <ul class="list-disc list-inside text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="checkout-form" method="POST" action="{{ route('checkout.store') }}" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                @csrf

                <div class="lg:col-span-2 space-y-8">
                    {{-- Delivery address --}}
                    <div class="border rounded p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">1. Delivery Address</h2>

                        <div class="space-y-3">
                            @foreach ($addresses as $address)
                                <label class="flex items-start gap-3 border rounded p-4 cursor-pointer hover:border-primary">
                                    <input type="radio" name="address_id" value="{{ $address->id }}" data-country="{{ $address->country }}" class="mt-1 address-choice" @checked((string) $selectedAddress === (string) $address->id)>
                                    <span>
                                        <span class="font-semibold text-gray-800">{{ $address->name }}</span>
                                        @if ($address->is_default)
                                            <span class="ml-2 text-xs bg-sky-100 text-sky-800 px-2 py-0.5 rounded">Default</span>
                                        @endif
                                        <span class="block text-sm text-gray-600">{{ $address->oneLine() }}</span>
                                        <span class="block text-sm text-gray-500">{{ $address->phone }}</span>
                                    </span>
                                </label>
                            @endforeach

                            <label class="flex items-center gap-3 border rounded p-4 cursor-pointer hover:border-primary {{ $addresses->isEmpty() ? 'hidden' : '' }}">
                                <input type="radio" name="address_id" value="new" class="address-choice" @checked($selectedAddress === 'new')>
                                <span class="font-semibold text-gray-800">Use a new address</span>
                            </label>
                        </div>

                        <div id="new-address-fields" class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4 {{ $selectedAddress === 'new' ? '' : 'hidden' }}">
                            <div>
                                <label class="block text-sm font-medium mb-1" for="name">Full name *</label>
                                <input id="name" name="name" type="text" value="{{ old('name', auth()->user()->name) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1" for="phone">Phone *</label>
                                <input id="phone" name="phone" type="text" value="{{ old('phone', auth()->user()->phone) }}" class="{{ $inputClass }}">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium mb-1" for="address_line">Street address *</label>
                                <input id="address_line" name="address_line" type="text" value="{{ old('address_line') }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1" for="city">City *</label>
                                <input id="city" name="city" type="text" value="{{ old('city') }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1" for="state">State / Region</label>
                                <input id="state" name="state" type="text" value="{{ old('state') }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1" for="country">Country *</label>
                                <select id="country" name="country" autocomplete="country-name" class="{{ $inputClass }} bg-white">
                                    <option value="">Choose a country...</option>
                                    @foreach (\App\Support\Countries::all() as $countryName)
                                        <option value="{{ $countryName }}" @selected(old('country', \App\Support\Countries::default()) === $countryName)>{{ $countryName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1" for="postal_code">Postal code</label>
                                <input id="postal_code" name="postal_code" type="text" value="{{ old('postal_code') }}" class="{{ $inputClass }}">
                            </div>
                            <label class="md:col-span-2 flex items-center gap-2 text-sm">
                                <input type="hidden" name="save_address" value="0">
                                <input type="checkbox" name="save_address" value="1" @checked(old('save_address', '1') == '1')>
                                Save this address for next time
                            </label>
                        </div>
                    </div>

                    {{-- Shipping --}}
                    <div class="border rounded p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">2. Shipping Method</h2>
                        <div class="space-y-3">
                            @foreach ($shippingOptions as $key => $option)
                                <label class="flex items-center justify-between border rounded p-4 cursor-pointer hover:border-primary {{ $option['available'] ? '' : 'hidden' }}" data-shipping-option data-countries='@json($option['countries'])'>
                                    <span class="flex items-start gap-3">
                                        <input type="radio" name="shipping_method" value="{{ $key }}" data-cost="{{ $option['cost'] }}" class="mt-1 shipping-choice" @checked($selectedShipping === $key) @disabled(! $option['available'])>
                                        <span>
                                            <span class="font-semibold text-gray-800">{{ $option['label'] }}</span>
                                            @if ($option['description'])
                                                <span class="block text-sm text-gray-500">{{ $option['description'] }}</span>
                                            @endif
                                            @if ($option['country_names'])
                                                <span class="block text-xs text-gray-500">Ships to: {{ implode(', ', $option['country_names']) }}</span>
                                            @endif
                                            @if ($option['free_over'] && ! $option['is_free'])
                                                <span class="block text-xs text-green-700">Free on orders over ${{ number_format($option['free_over'], 2) }}</span>
                                            @endif
                                        </span>
                                    </span>
                                    <span class="font-bold {{ $option['is_free'] ? 'text-green-700' : 'text-gray-800' }}">
                                        {{ $option['is_free'] ? 'Free' : '$' . number_format($option['cost'], 2) }}
                                    </span>
                                </label>
                            @endforeach
                            <p id="no-shipping-message" class="hidden p-4 rounded border border-red-200 bg-red-50 text-red-700 text-sm">
                                We do not ship to this country yet. Please choose another address or contact us.
                            </p>
                            <p id="shipping-country-hint" class="hidden text-sm text-gray-500">Enter your country to see the shipping options.</p>
                        </div>
                    </div>

                    {{-- Payment --}}
                    <div class="border rounded p-6">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">3. Payment Method</h2>
                        <div class="space-y-3">
                            @foreach (Order::availablePaymentMethods() as $key => $label)
                                <label class="flex items-center gap-3 border rounded p-4 cursor-pointer hover:border-primary">
                                    <input type="radio" name="payment_method" value="{{ $key }}" @checked(old('payment_method', 'cod') === $key)>
                                    <span class="font-semibold text-gray-800">{{ $label }}</span>
                                    @if ($key === 'paypal')
                                        <span class="text-sm text-gray-500">Pay securely with your PayPal account or card on the next step.</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>

                        <label class="block text-sm font-medium mt-6 mb-1" for="notes">Order notes (optional)</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="1000" class="{{ $inputClass }}" placeholder="Delivery instructions, etc.">{{ old('notes') }}</textarea>
                    </div>
                </div>

                {{-- Summary --}}
                <aside class="lg:col-span-1">
                    <div class="bg-gray-50 border rounded p-6 lg:sticky lg:top-28">
                        <h2 class="text-xl font-bold text-gray-800 mb-4">Order Summary</h2>

                        <ul class="divide-y mb-4">
                            @foreach ($lines as $line)
                                @php $img = ImageUrl::make($line['product']->image); @endphp
                                <li class="py-3 flex gap-3">
                                    <div class="w-14 h-14 bg-white border rounded overflow-hidden flex-shrink-0">
                                        @if ($img)
                                            <img src="{{ $img }}" alt="{{ $line['product']->name }}" class="w-full h-full object-cover">
                                        @endif
                                    </div>
                                    <div class="flex-1 text-sm">
                                        <p class="font-semibold text-gray-800">{{ $line['product']->name }}</p>
                                        @if ($line['variant'])
                                            <p class="text-gray-500">Size: {{ $line['variant']->size }}</p>
                                        @endif
                                        <p class="text-gray-500">{{ $line['quantity'] }} × ${{ number_format($line['price'], 2) }}</p>
                                    </div>
                                    <span class="text-sm font-bold">${{ number_format($line['total'], 2) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between">
                                <span>Subtotal</span>
                                <span class="font-semibold">${{ number_format($summary['subtotal'], 2) }}</span>
                            </div>
                            @if ($summary['discount'] > 0)
                                <div class="flex justify-between text-green-700">
                                    <span>Discount ({{ $summary['coupon']['code'] }})</span>
                                    <span class="font-semibold">-${{ number_format($summary['discount'], 2) }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between">
                                <span>Shipping</span>
                                <span class="font-semibold" id="summary-shipping">$0.00</span>
                            </div>
                            <div class="flex justify-between border-t pt-3 text-lg">
                                <span class="font-bold">Total</span>
                                <span class="font-bold text-primary" id="summary-total" data-base="{{ $summary['total'] }}">${{ number_format($summary['total'], 2) }}</span>
                            </div>
                        </div>

                        <button type="submit" id="place-order-btn" class="mt-6 w-full bg-sky-800 text-white py-3 rounded hover:bg-primary transition font-semibold">Place Order</button>
                        <a href="{{ route('cart.index') }}" class="block text-center text-sm text-gray-500 hover:text-primary mt-3">Back to cart</a>
                    </div>
                </aside>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('checkout-form');
            const newFields = document.getElementById('new-address-fields');
            const totalEl = document.getElementById('summary-total');
            const shippingEl = document.getElementById('summary-shipping');
            const money = (v) => '$' + Number(v || 0).toFixed(2);

            const normalize = (c) => (c || '').trim().replace(/\s+/g, ' ').toLowerCase();

            // Country of the chosen address (or of the new address form).
            const selectedCountry = () => {
                const checked = form.querySelector('.address-choice:checked');
                if (checked && checked.value !== 'new') return checked.dataset.country || '';
                return form.querySelector('#country')?.value || '';
            };

            // Show only the methods that ship to that country (methods with no countries ship everywhere).
            const refreshShipping = () => {
                const country = normalize(selectedCountry());
                let visible = 0;
                let restricted = 0;

                form.querySelectorAll('[data-shipping-option]').forEach((option) => {
                    const input = option.querySelector('.shipping-choice');
                    const countries = JSON.parse(option.dataset.countries || '[]');
                    if (countries.length) restricted++;
                    const ok = countries.length === 0 || (country !== '' && countries.includes(country));
                    option.classList.toggle('hidden', !ok);
                    input.disabled = !ok;
                    if (!ok) input.checked = false;
                    if (ok) visible++;
                });

                if (visible && !form.querySelector('.shipping-choice:checked')) {
                    form.querySelector('.shipping-choice:not(:disabled)').checked = true;
                }

                document.getElementById('no-shipping-message').classList.toggle('hidden', visible > 0 || country === '');
                document.getElementById('shipping-country-hint').classList.toggle('hidden', !(visible === 0 && country === '' && restricted > 0));
                document.getElementById('place-order-btn').disabled = visible === 0;
                refreshTotals();
            };

            const refreshAddress = () => {
                const checked = form.querySelector('.address-choice:checked');
                newFields.classList.toggle('hidden', !!checked && checked.value !== 'new');
                refreshShipping();
            };

            const refreshTotals = () => {
                const checked = form.querySelector('.shipping-choice:checked');
                const cost = checked ? Number(checked.dataset.cost) : 0;
                shippingEl.textContent = !checked ? '—' : (cost > 0 ? money(cost) : 'Free');
                totalEl.textContent = money(Number(totalEl.dataset.base) + cost);
            };

            form.querySelectorAll('.address-choice').forEach((el) => el.addEventListener('change', refreshAddress));
            form.querySelectorAll('.shipping-choice').forEach((el) => el.addEventListener('change', refreshTotals));
            form.querySelector('#country')?.addEventListener('change', refreshShipping);
            form.addEventListener('submit', () => {
                const btn = document.getElementById('place-order-btn');
                btn.disabled = true;
                btn.textContent = 'Placing order...';
            });

            refreshAddress();
        });
    </script>
@endpush
