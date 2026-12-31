<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * The email is the login and cannot be changed here, so only name and phone are accepted.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'phone' => ['required', 'string', 'min:7', 'max:20', Rule::unique('users', 'phone')->ignore($this->user()->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'The mobile number field is required.',
            'phone.min' => 'The mobile number must be at least 7 characters.',
            'phone.max' => 'The mobile number may not be greater than 20 characters.',
            'phone.unique' => 'This mobile number is already registered.',
        ];
    }
}
