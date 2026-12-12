<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'document_type' => ['required', 'string', 'max:20'],
            'document_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'document_number')
                    ->where(fn ($q) => $q->where('document_type', $this->input('document_type'))),
            ],
            'username' => ['nullable', 'string', 'max:60', 'alpha_dash', 'unique:customers,username'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', 'unique:customers,email'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
        ];
    }
}