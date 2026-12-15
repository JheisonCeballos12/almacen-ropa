<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'document_type' => strtoupper(trim((string) $this->input('document_type', ''))),
            'document_number' => trim((string) $this->input('document_number', '')),
            'username' => trim((string) $this->input('username', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
        ]);
    }

    public function rules(): array
    {
        $docType = (string) $this->input('document_type', '');

        return [
            'full_name' => ['required', 'string', 'max:150'],
            'document_type' => ['required', 'string', 'in:CC,CE,NIT,TI,PAS'],
            'document_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('customers', 'document_number')->where(
                    fn ($query) => $query->where('document_type', $docType)
                ),
            ],
            'username' => ['nullable', 'string', 'max:60', 'unique:customers,username'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:customers,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'document_number.unique' => 'Ya existe un cliente con este tipo y número de documento.',
            'email.unique' => 'Este correo electrónico ya está registrado.',
            'username.unique' => 'Este nombre de usuario ya está en uso.',
        ];
    }
}