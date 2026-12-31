@extends('frontend.layouts.app')

@section('title', 'My Account | ' . config('app.name', 'E-Commerce'))

@php
    $inputClass = 'w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition';
@endphp

@section('content')
    <div class="relative bg-sky-700 text-white h-56 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h1 class="text-4xl font-bold mb-2">My Account</h1>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">My Account</li>
            </ul>
        </div>
    </div>

    <section class="py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                {{-- Side menu --}}
                <aside class="lg:col-span-1">
                    <div class="bg-gray-50 border rounded p-5">
                        <div class="flex items-center gap-3 mb-5 pb-5 border-b">
                            <div class="w-12 h-12 rounded-full bg-sky-800 text-white flex items-center justify-center text-xl font-bold">
                                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="font-bold text-gray-800 truncate" data-account-name>{{ $user->name }}</p>
                                <p class="text-xs text-gray-500 truncate">{{ $user->email }}</p>
                            </div>
                        </div>
                        <nav>
                            <ul class="space-y-1 text-sm">
                                <li><a href="#account-details" class="block px-3 py-2 rounded hover:bg-white hover:text-primary"><i class="fa-regular fa-user w-5"></i> Account Details</a></li>
                                <li><a href="#change-password" class="block px-3 py-2 rounded hover:bg-white hover:text-primary"><i class="fa-solid fa-lock w-5"></i> Change Password</a></li>
                                <li><a href="#addresses" class="block px-3 py-2 rounded hover:bg-white hover:text-primary"><i class="fa-solid fa-location-dot w-5"></i> Addresses</a></li>
                                <li><a href="{{ route('orders.index') }}" class="block px-3 py-2 rounded hover:bg-white hover:text-primary"><i class="fa-solid fa-bag-shopping w-5"></i> My Orders <span class="text-gray-400">({{ $ordersCount }})</span></a></li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-3 py-2 rounded hover:bg-white text-red-500"><i class="fa-solid fa-arrow-right-from-bracket w-5"></i> Sign Out</button>
                                    </form>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </aside>

                <div class="lg:col-span-3 space-y-8">
                    {{-- Account details --}}
                    <div id="account-details" class="border rounded p-6 scroll-mt-28">
                        <h2 class="text-xl font-bold text-gray-800 mb-1">Account Details</h2>
                        <p class="text-sm text-gray-500 mb-6">Update your name and mobile number.</p>

                        <form id="account-form" action="{{ route('account.update') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4" data-ajax-form novalidate>
                            @csrf
                            <div data-form-message class="hidden md:col-span-2 p-3 rounded text-sm" role="status"></div>

                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                                <input id="name" name="name" type="text" value="{{ $user->name }}" autocomplete="name" class="{{ $inputClass }}" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="name"></p>
                            </div>
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Mobile <span class="text-red-500">*</span></label>
                                <input id="phone" name="phone" type="tel" value="{{ $user->phone }}" autocomplete="tel" class="{{ $inputClass }}" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="phone"></p>
                            </div>
                            <div class="md:col-span-2">
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                <input id="email" type="email" value="{{ $user->email }}" class="{{ $inputClass }} bg-gray-100 text-gray-500 cursor-not-allowed" readonly disabled>
                                <p class="text-xs text-gray-500 mt-1">Your email is your login and cannot be changed here.</p>
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition">Save Changes</button>
                            </div>
                        </form>
                    </div>

                    {{-- Change password --}}
                    <div id="change-password" class="border rounded p-6 scroll-mt-28">
                        <h2 class="text-xl font-bold text-gray-800 mb-1">Change Password</h2>
                        <p class="text-sm text-gray-500 mb-6">At least 8 characters, with letters and numbers.</p>

                        <form id="password-form" action="{{ route('account.password') }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4" data-ajax-form data-reset-on-success novalidate>
                            @csrf
                            <div data-form-message class="hidden md:col-span-2 p-3 rounded text-sm" role="status"></div>

                            <div class="md:col-span-2">
                                <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Current Password <span class="text-red-500">*</span></label>
                                <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $inputClass }}" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="current_password"></p>
                            </div>
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password <span class="text-red-500">*</span></label>
                                <input id="password" name="password" type="password" autocomplete="new-password" class="{{ $inputClass }}" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password"></p>
                            </div>
                            <div>
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password <span class="text-red-500">*</span></label>
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $inputClass }}" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password_confirmation"></p>
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="bg-sky-800 text-white px-6 py-3 rounded hover:bg-primary transition">Change Password</button>
                            </div>
                        </form>
                    </div>

                    {{-- Addresses --}}
                    <div id="addresses" class="border rounded p-6 scroll-mt-28">
                        <div class="flex flex-wrap justify-between items-start gap-3 mb-6">
                            <div>
                                <h2 class="text-xl font-bold text-gray-800 mb-1">Saved Addresses</h2>
                                <p class="text-sm text-gray-500">Choose one of them at checkout, or add a new one there.</p>
                            </div>
                            <button type="button" id="add-address-btn" class="bg-sky-800 text-white px-4 py-2 rounded hover:bg-primary transition text-sm">
                                <i class="fa-solid fa-plus mr-1"></i> Add address
                            </button>
                        </div>

                        @php $fieldClass = 'w-full border p-2.5 rounded text-sm focus:outline-none focus:border-primary'; @endphp
                        <form id="address-form" class="hidden border rounded p-5 mb-6 bg-gray-50"
                              data-store-url="{{ route('account.addresses.store') }}"
                              data-update-url="{{ route('account.addresses.update', ['address' => '__ID__']) }}" novalidate>
                            <h3 class="font-bold text-gray-800 mb-4" id="address-form-title">New address</h3>
                            <div data-form-message class="hidden mb-4 p-3 rounded text-sm" role="status"></div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ([
                                    ['name', 'Full name', true, 'name'],
                                    ['phone', 'Phone', true, 'tel'],
                                    ['address_line', 'Street address', true, 'street-address'],
                                    ['city', 'City', true, 'address-level2'],
                                    ['state', 'State / Region', false, 'address-level1'],
                                    ['postal_code', 'Postal code', false, 'postal-code'],
                                ] as [$field, $label, $required, $autocomplete])
                                    <div class="{{ $field === 'address_line' ? 'md:col-span-2' : '' }}">
                                        <label for="addr_{{ $field }}" class="block text-sm font-medium mb-1">{{ $label }}{{ $required ? ' *' : '' }}</label>
                                        <input id="addr_{{ $field }}" name="{{ $field }}" type="text" autocomplete="{{ $autocomplete }}" class="{{ $fieldClass }}">
                                        <p class="text-red-500 text-xs mt-1 hidden" data-error="{{ $field }}"></p>
                                    </div>
                                @endforeach
                                <div>
                                    <label for="addr_country" class="block text-sm font-medium mb-1">Country *</label>
                                    <select id="addr_country" name="country" autocomplete="country-name" class="{{ $fieldClass }} bg-white" data-default="{{ \App\Support\Countries::default() }}">
                                        <option value="">Choose a country...</option>
                                        @foreach (\App\Support\Countries::all() as $countryName)
                                            <option value="{{ $countryName }}">{{ $countryName }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-red-500 text-xs mt-1 hidden" data-error="country"></p>
                                </div>
                                <label class="flex items-center gap-2 text-sm self-end pb-2">
                                    <input type="checkbox" name="is_default" value="1" id="addr_is_default"> Make this my default address
                                </label>
                            </div>
                            <div class="flex gap-3 mt-5">
                                <button type="submit" class="bg-sky-800 text-white px-5 py-2 rounded hover:bg-primary transition text-sm">Save address</button>
                                <button type="button" id="cancel-address-btn" class="border px-5 py-2 rounded text-sm hover:bg-white">Cancel</button>
                            </div>
                        </form>

                        <div id="address-message" class="hidden mb-4 p-3 rounded text-sm" role="status"></div>

                        <p id="addresses-empty" class="text-gray-500 text-sm {{ $addresses->isEmpty() ? '' : 'hidden' }}">You have no saved addresses yet.</p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach ($addresses as $address)
                                <div class="border rounded p-4 text-sm relative" data-address-card data-address-id="{{ $address->id }}">
                                    <span data-default-badge class="absolute top-3 right-3 text-xs bg-sky-100 text-sky-800 px-2 py-0.5 rounded {{ $address->is_default ? '' : 'hidden' }}">Default</span>
                                    <p class="font-semibold text-gray-800">{{ $address->name }}</p>
                                    <p class="text-gray-600">{{ $address->oneLine() }}</p>
                                    <p class="text-gray-500">{{ $address->phone }}</p>
                                    <div class="flex gap-4 mt-3">
                                        <button type="button" data-edit-address data-address="{{ json_encode($address->only(['id', 'name', 'phone', 'address_line', 'city', 'state', 'country', 'postal_code', 'is_default'])) }}" class="text-sky-800 hover:underline">Edit</button>
                                        <button type="button" data-make-default data-url="{{ route('account.addresses.default', $address) }}" class="text-sky-800 hover:underline {{ $address->is_default ? 'hidden' : '' }}">Set as default</button>
                                        <button type="button" data-delete-address data-url="{{ route('account.addresses.destroy', $address) }}" class="text-red-500 hover:underline">Delete</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Recent orders --}}
                    @if ($recentOrders->isNotEmpty())
                        <div class="border rounded p-6">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-xl font-bold text-gray-800">Recent Orders</h2>
                                <a href="{{ route('orders.index') }}" class="text-sm text-primary hover:underline">View all</a>
                            </div>
                            <ul class="divide-y text-sm">
                                @foreach ($recentOrders as $order)
                                    <li class="py-3 flex flex-wrap justify-between items-center gap-2">
                                        <a href="{{ route('orders.show', $order) }}" class="font-semibold text-gray-800 hover:text-primary">{{ $order->order_number }}</a>
                                        <span class="text-gray-500">{{ $order->created_at->format('M j, Y') }}</span>
                                        <span class="font-bold">${{ number_format($order->grand_total, 2) }}</span>
                                        <span class="px-2 py-0.5 rounded text-xs font-semibold {{ $order->statusBadgeClasses() }}">{{ $order->statusLabel() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/frontend/account.js') }}"></script>
@endpush
