<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('address_id') === 'new' && $this->filled('country')) {
            $this->merge(['country' => \App\Support\Countries::normalize($this->input('country')) ?? $this->input('country')]);
        }
    }

    public function rules(): array
    {
        $newAddress = fn () => $this->input('address_id') === 'new';

        return [
            'address_id' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value !== 'new' && ! $this->user()->addresses()->whereKey((int) $value)->exists()) {
                    $fail('Please choose a valid delivery address.');
                }
            }],
            'name' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:255'],
            'phone' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:30'],
            'address_line' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:255'],
            'city' => [Rule::requiredIf($newAddress), 'nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'country' => [Rule::requiredIf($newAddress), 'nullable', 'string', Rule::when($newAddress, [\App\Support\Countries::rule()])],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'save_address' => ['nullable', 'boolean'],
            'shipping_method' => ['required', Rule::in(\App\Models\ShippingMethod::where('status', true)->pluck('code')->all())],
            'payment_method' => ['required', Rule::in(array_keys(Order::availablePaymentMethods()))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'address_id.required' => 'Please choose a delivery address.',
            'country.in' => 'Please choose a country from the list.',
            'shipping_method.in' => 'Please choose a shipping method.',
            'payment_method.in' => 'Please choose a payment method.',
        ];
    }
}
