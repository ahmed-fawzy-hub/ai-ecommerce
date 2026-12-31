@extends('frontend.layouts.app')

@section('title', 'Register | ' . config('app.name', 'E-Commerce'))

@section('content')
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center" style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Register</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ url('/') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Register</li>
            </ul>
        </div>
    </div>

    <section class="py-20">
        <div class="container mx-auto px-4">
            <div class="flex justify-center">
                <div class="w-full lg:w-1/2">
                    <div class="bg-gray-50 border rounded-lg p-8 shadow-sm">
                        <h4 class="text-2xl font-bold text-center mb-2">Create New Account</h4>
                        <p class="text-center text-sm mb-8 text-gray-500">
                            Already have an account?
                            <a href="{{ Route::has('login') ? route('login') : '#' }}" class="text-primary hover:underline">Log in instead!</a>
                        </p>

                        <div id="register-success" class="hidden mb-6 p-4 rounded border border-green-200 bg-green-50 text-green-700 text-sm flex items-center gap-2" role="status">
                            <i class="fa-solid fa-circle-check"></i>
                            <span id="register-success-text"></span>
                        </div>

                        <div id="register-error" class="hidden mb-6 p-4 rounded border border-red-200 bg-red-50 text-red-700 text-sm flex items-center gap-2" role="alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span id="register-error-text"></span>
                        </div>

                        <form id="registerForm" action="{{ route('register.store') }}" method="POST" class="space-y-4" novalidate>
                            @csrf

                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Name <span class="text-red-500">*</span></label>
                                <input
                                    type="text"
                                    id="name"
                                    name="name"
                                    value="{{ old('name') }}"
                                    placeholder="Full Name *"
                                    autocomplete="name"
                                    class="w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition"
                                    required
                                />
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="name"></p>
                            </div>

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
                                <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Mobile Number <span class="text-red-500">*</span></label>
                                <input
                                    type="tel"
                                    id="phone"
                                    name="phone"
                                    value="{{ old('phone') }}"
                                    placeholder="Mobile Number *"
                                    autocomplete="tel"
                                    class="w-full bg-white border border-gray-300 p-3 rounded focus:outline-none focus:border-primary transition"
                                    required
                                />
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="phone"></p>
                            </div>

                            <div>
                                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        placeholder="Password (min 6 characters) *"
                                        autocomplete="new-password"
                                        class="w-full bg-white border border-gray-300 p-3 pr-10 rounded focus:outline-none focus:border-primary transition"
                                        required
                                    />
                                    <button type="button" class="toggle-password absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600" data-target="password" aria-label="Toggle password visibility">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password"></p>
                            </div>

                            <div>
                                <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <input
                                        type="password"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        placeholder="Confirm Password *"
                                        autocomplete="new-password"
                                        class="w-full bg-white border border-gray-300 p-3 pr-10 rounded focus:outline-none focus:border-primary transition"
                                        required
                                    />
                                    <button type="button" class="toggle-password absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600" data-target="password_confirmation" aria-label="Toggle confirm password visibility">
                                        <i class="fa-regular fa-eye"></i>
                                    </button>
                                </div>
                                <p class="text-red-500 text-xs mt-1 hidden" data-error="password_confirmation"></p>
                            </div>

                            <div class="pt-4">
                                <button
                                    type="submit"
                                    id="registerSubmitBtn"
                                    class="w-full bg-primary text-white font-medium py-3 rounded hover:bg-secondary transition shadow-lg disabled:opacity-60 disabled:cursor-not-allowed"
                                >
                                    Register
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('registerForm');
    if (!form) return;

    const submitBtn = document.getElementById('registerSubmitBtn');
    const successBox = document.getElementById('register-success');
    const successText = document.getElementById('register-success-text');
    const errorBox = document.getElementById('register-error');
    const errorText = document.getElementById('register-error-text');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const fields = ['name', 'email', 'phone', 'password', 'password_confirmation'];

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

        if (field === 'name') {
            if (!val) return setFieldError(field, 'The name field is required.'), false;
            if (val.length < 3) return setFieldError(field, 'Name must be at least 3 characters.'), false;
        }

        if (field === 'email') {
            if (!val) return setFieldError(field, 'The email field is required.'), false;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(val)) return setFieldError(field, 'Please enter a valid email address.'), false;
        }

        if (field === 'phone') {
            if (!val) return setFieldError(field, 'The mobile number field is required.'), false;
            if (val.length < 7) return setFieldError(field, 'Please enter a valid mobile number.'), false;
        }

        if (field === 'password') {
            if (!input.value) return setFieldError(field, 'The password field is required.'), false;
            if (input.value.length < 6) return setFieldError(field, 'Password must be at least 6 characters.'), false;
        }

        if (field === 'password_confirmation') {
            const password = document.getElementById('password')?.value || '';
            if (!input.value) return setFieldError(field, 'Please confirm your password.'), false;
            if (input.value !== password) return setFieldError(field, 'Password confirmation does not match.'), false;
        }

        setFieldError(field, '');
        return true;
    };

    fields.forEach((field) => {
        const input = document.getElementById(field);
        if (!input) return;

        input.addEventListener('input', () => {
            if (field === 'password' && document.getElementById('password_confirmation')?.value) {
                validateField('password_confirmation');
            }
            validateField(field);
        });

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
        submitBtn.textContent = 'Registering...';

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
                        if (field === 'password') {
                            const confirmMsg = list.find((m) => m.toLowerCase().includes('confirmation'));
                            const otherMsg = list.find((m) => !m.toLowerCase().includes('confirmation'));
                            if (otherMsg) setFieldError('password', otherMsg);
                            if (confirmMsg) setFieldError('password_confirmation', confirmMsg);
                        } else if (list[0]) {
                            setFieldError(field, list[0]);
                        }
                    });
                } else {
                    errorText.textContent = data.message || 'Registration failed. Please try again.';
                    errorBox.classList.remove('hidden');
                }
                return;
            }

            successText.textContent = data.message || 'User registered successfully!';
            successBox.classList.remove('hidden');
            form.reset();
            clearAllErrors();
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
