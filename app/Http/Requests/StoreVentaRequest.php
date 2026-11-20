<?php

namespace App\Http\Requests;

use App\Models\Venta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVentaRequest extends FormRequest
{
    /** Días hacia atrás en los que se permite registrar una venta (p. ej. un fiado olvidado). */
    public const DIAS_RETROACTIVOS = 7;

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
            'tipo_venta' => ['required', Rule::in([Venta::TIPO_CONTADO, Venta::TIPO_FIADO])],
            // Regla de negocio 5: una venta fiada debe tener un cliente.
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id', 'required_if:tipo_venta,'.Venta::TIPO_FIADO],
            'fecha' => [
                'nullable',
                'date',
                'before_or_equal:today',
                'after_or_equal:'.now()->subDays(self::DIAS_RETROACTIVOS)->toDateString(),
            ],
            'metodo_pago' => ['nullable', Rule::in(Venta::METODOS_PAGO)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tipo_venta.required' => 'Selecciona el tipo de pago.',
            'tipo_venta.in' => 'El tipo de pago no es válido.',
            'cliente_id.required_if' => 'Una venta fiada necesita un cliente.',
            'cliente_id.exists' => 'El cliente seleccionado no existe.',
            'fecha.date' => 'La fecha no es válida.',
            'fecha.before_or_equal' => 'La fecha no puede ser posterior a hoy.',
            'fecha.after_or_equal' => 'Solo puedes registrar ventas de los últimos '.self::DIAS_RETROACTIVOS.' días.',
            'metodo_pago.in' => 'El medio de pago no es válido.',
            'items.required' => 'Agrega al menos un producto a la venta.',
            'items.min' => 'Agrega al menos un producto a la venta.',
            'items.*.cantidad.min' => 'La cantidad debe ser mayor que cero.',
            'items.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
        ];
    }
}
