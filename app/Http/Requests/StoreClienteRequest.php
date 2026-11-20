<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La ruta ya está protegida por el middleware de rol (admin o empleado).
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120'],
            'identificacion' => ['required', 'string', 'max:30', 'unique:clientes,identificacion'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:200'],
            // Solo el administrador define el límite; el controlador lo ignora para empleados.
            'limite_credito' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
            'identificacion.required' => 'La identificación es obligatoria.',
            'identificacion.unique' => 'Ya existe un cliente con esta identificación.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'limite_credito.numeric' => 'El límite de crédito debe ser un número.',
            'limite_credito.min' => 'El límite de crédito no puede ser negativo.',
        ];
    }
}
