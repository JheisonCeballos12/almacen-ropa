<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('customer');
    }

    public function rules(): array
    {
        $customerId = $this->user('customer')->id;

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'document_type' => ['required', 'string', 'max:20'],
            'document_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'document_number')
                    ->where(fn ($q) => $q->where('document_type', $this->input('document_type')))
                    ->ignore($customerId),
            ],
            'username' => ['nullable', 'string', 'max:60', 'alpha_dash', Rule::unique('customers', 'username')->ignore($customerId)],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:150', Rule::unique('customers', 'email')->ignore($customerId)],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
        ];
    }
}