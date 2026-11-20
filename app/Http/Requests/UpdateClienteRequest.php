<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo el administrador edita clientes (ruta protegida por rol:admin).
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Cliente $cliente */
        $cliente = $this->route('cliente');

        return [
            'nombre' => ['required', 'string', 'max:120'],
            'identificacion' => ['required', 'string', 'max:30', Rule::unique('clientes', 'identificacion')->ignore($cliente->id)],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:120'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'limite_credito' => ['required', 'numeric', 'min:0', 'max:999999999'],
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
            'identificacion.unique' => 'Ya existe otro cliente con esta identificación.',
            'correo.email' => 'El correo no tiene un formato válido.',
            'limite_credito.required' => 'Indica el límite de crédito.',
            'limite_credito.numeric' => 'El límite de crédito debe ser un número.',
            'limite_credito.min' => 'El límite de crédito no puede ser negativo.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Cliente $cliente */
            $cliente = $this->route('cliente');
            $limite = (float) $this->input('limite_credito');

            // No se puede fijar un límite por debajo de lo que el cliente ya debe.
            if (is_numeric($this->input('limite_credito')) && $limite < (float) $cliente->saldo) {
                $validator->errors()->add(
                    'limite_credito',
                    'El límite no puede ser menor al saldo pendiente actual ($'.number_format((float) $cliente->saldo, 0, ',', '.').').'
                );
            }
        });
    }
}
