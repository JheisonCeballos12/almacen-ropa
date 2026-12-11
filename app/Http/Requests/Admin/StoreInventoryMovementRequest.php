<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('web')?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'movement_type' => ['required', 'string', 'in:purchase_in,adjustment_in,adjustment_out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Debes indicar un motivo o justificación para el movimiento de inventario.',
            'quantity.min' => 'La cantidad debe ser al menos 1 unidad.',
        ];
    }
}