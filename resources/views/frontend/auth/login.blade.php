@extends('frontend.layouts.app')

@section('title', 'Login | ' . config('app.name', 'E-Commerce'))

@section('content')
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Login</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ url('/') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Login</li>
            </ul>
        </div>
    </div>

    <section class="py-20">
        <div class="container mx-auto px-4">
            <div class="flex justify-center">
                <div class="w-full lg:w-1/2">
                    <div class="bg-gray-50 border rounded-lg p-8 shadow-sm">
                        <h4 class="text-2xl font-bold text-center mb-6">Login to Your Account</h4>

                        @if (session('status'))
                            <div id="login-status" class="mb-6 p-4 rounded border border-green-200 bg-green-50 text-green-700 text-sm flex items-center gap-2" role="status">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        <div id="login-success" class="hidden mb-6 p-4 rounded border border-green-200 bg-green-50 text-green-700 text-sm flex items-center gap-2" role="status">
                            <i class="fa-solid fa-circle-check"></i>
                            <span id="login-success-text"></span>
                        </div>

                        <div id="login-error" class="hidden mb-6 p-4 rounded border border-red-200 bg-red-50 text-red-700 text-sm flex items-center gap-2" role="alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span id="login-error-text"></span>
                        </div>

                        <form id="loginForm" action="{{ route('login.store') }}" method="POST" class="space-y-4" novalidate>
                            @csrf

                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="Email Address *"
                                    autocomplete="email"
                                    class="w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition"
                                    required
                                />
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="email"></p>
                            </div>

                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        placeholder="Password *"
                                        autocomplete="current-password"
                                        class="w-full bg-white border border-gray-300 p-3 pr-10 rounded focus:outline-none focus:border-primary transition"
                                        required
                                    />
                                    <button type="button" class="toggle-password absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600" data-target="password" aria-label="Toggle password visibility">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password"></p>
                            </div>

                            <div class="flex items-center">
                                <input
                                    type="checkbox"
                                    id="remember"
                                    name="remember"
                                    value="1"
                                    class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary cursor-pointer"
                                />
                                <label for="remember" class="ml-2 text-sm text-gray-600 cursor-pointer">Remember me</label>
                            </div>

                            <div>
                                <button
                                    type="submit"
                                    id="loginSubmitBtn"
                                    class="w-full bg-primary text-white font-medium py-3 rounded hover:bg-secondary transition shadow-lg disabled:opacity-60 disabled:cursor-not-allowed"
                                >
                                    Login
                                </button>
                            </div>
                        </form>

                        <div class="mt-6 text-center text-sm space-y-2">
                            <p>
                                <a href="{{ Route::has('password.request') ? route('password.request') : '#' }}" class="text-gray-500 hover:text-primary transition">Lost your password?</a>
                            </p>
                            <p class="text-gray-600">
                                No account?
                                <a href="{{ Route::has('register') ? route('register') : '#' }}" class="text-primary font-bold hover:underline">Create one here.</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('loginForm');
    if (!form) return;

    const submitBtn = document.getElementById('loginSubmitBtn');
    const successBox = document.getElementById('login-success');
    const successText = document.getElementById('login-success-text');
    const errorBox = document.getElementById('login-error');
    const errorText = document.getElementById('login-error-text');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const fields = ['email', 'password'];

    const setFieldError = (field, message) => {
        const input = document.getElementById(field);
        const errorEl = form.querySelector(`[data-error="${field}"]`);
        if (!input || !errorEl) return;

        if (message) {
            errorEl.textContent = message;
            errorEl.classList.remove('hidden');
            input.classList.remove('border-gray-300', 'focus:border-primary');
            input.classList.add('border-red-500', 'focus:border-red-500');
        } else {
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
            input.classList.remove('border-red-500', 'focus:border-red-500');
            input.classList.add('border-gray-300', 'focus:border-primary');
        }
    };

    const clearAllErrors = () => {
        fields.forEach((field) => setFieldError(field, ''));
        errorBox.classList.add('hidden');
        errorText.textContent = '';
    };

    const validateField = (field) => {
        const input = document.getElementById(field);
        if (!input) return true;
        const val = input.value.trim();

        if (field === 'email') {
            if (!val) return setFieldError(field, 'The email field is required.'), false;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(val)) return setFieldError(field, 'Please enter a valid email address.'), false;
        }

        if (field === 'password') {
            if (!input.value) return setFieldError(field, 'The password field is required.'), false;
        }

        setFieldError(field, '');
        return true;
    };

    fields.forEach((field) => {
        const input = document.getElementById(field);
        if (!input) return;

        input.addEventListener('input', () => validateField(field));
        input.addEventListener('blur', () => validateField(field));
    });

    form.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target);
            const icon = btn.querySelector('i');
            if (!target || !icon) return;

            const isPassword = target.type === 'password';
            target.type = isPassword ? 'text' : 'password';
            icon.classList.toggle('fa-eye', !isPassword);
            icon.classList.toggle('fa-eye-slash', isPassword);
        });
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        successBox.classList.add('hidden');
        successText.textContent = '';
        clearAllErrors();

        let isValid = true;
        fields.forEach((field) => {
            if (!validateField(field)) {
                isValid = false;
            }
        });

        if (!isValid) {
            return;
        }

        const originalText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = 'Logging in...';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            const data = await response.json();

            if (!response.ok) {
                if (response.status === 422 && data.errors) {
                    Object.entries(data.errors).forEach(([field, messages]) => {
                        const list = Array.isArray(messages) ? messages : [messages];
                        if (list[0]) {
                            setFieldError(field, list[0]);
                        }
                    });
                } else {
                    errorText.textContent = data.message || 'Login failed. Please try again.';
                    errorBox.classList.remove('hidden');
                }
                return;
            }

            successText.textContent = data.message || 'Login successful';
            successBox.classList.remove('hidden');
            clearAllErrors();

            const redirectUrl = data.redirect || '{{ url('/') }}';
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 400);
        } catch (err) {
            errorText.textContent = 'Something went wrong. Please check your connection and try again.';
            errorBox.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    });
});
</script>
@endpush
