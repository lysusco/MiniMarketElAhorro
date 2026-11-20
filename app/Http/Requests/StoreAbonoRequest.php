<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAbonoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'monto' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'metodo_pago' => ['required', Rule::in(['efectivo', 'transferencia', 'otro'])],
            'observacion' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monto.required' => 'Ingresa el valor del abono.',
            'monto.numeric' => 'El valor del abono debe ser un número.',
            'monto.gt' => 'El abono debe ser mayor que cero.',
            'metodo_pago.required' => 'Selecciona el medio de pago.',
            'metodo_pago.in' => 'El medio de pago no es válido.',
        ];
    }
}
