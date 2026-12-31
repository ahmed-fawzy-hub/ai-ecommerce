@extends('frontend.layouts.app')

@section('title', 'Choose a New Password | ' . config('app.name', 'E-Commerce'))

@section('content')
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">New Password</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Reset Password</li>
            </ul>
        </div>
    </div>

    <section class="py-20">
        <div class="container mx-auto px-4">
            <div class="flex justify-center">
                <div class="w-full lg:w-1/2">
                    <div class="bg-gray-50 border rounded-lg p-8 shadow-sm">
                        <h4 class="text-2xl font-bold text-center mb-2">Choose a new password</h4>
                        <p class="text-center text-sm mb-8 text-gray-500">At least 8 characters, with letters and numbers.</p>

                        <div data-form-message class="hidden mb-6 p-4 rounded border text-sm" role="status"></div>

                        <form id="resetForm" action="{{ route('password.update') }}" method="POST" class="space-y-4" data-auth-form novalidate>
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">

                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                                <input type="email" id="email" name="email" value="{{ $email }}" autocomplete="email"
                                       class="w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="email"></p>
                            </div>
                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">New Password <span class="text-red-500">*</span></label>
                                <input type="password" id="password" name="password" autocomplete="new-password"
                                       class="w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password"></p>
                            </div>
                            <div>
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password <span class="text-red-500">*</span></label>
                                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                                       class="w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition" required>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password_confirmation"></p>
                            </div>

                            <button type="submit" class="w-full bg-sky-800 text-white py-3 rounded hover:bg-primary transition font-semibold">Reset Password</button>

                            <p class="text-center text-sm text-gray-500">
                                Link expired? <a href="{{ route('password.request') }}" class="text-primary hover:underline">Ask for a new one</a>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @include('frontend.auth.partials.ajax-form-script')
@endpush
