<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAbonoRequest;
use App\Models\Abono;
use App\Models\Cliente;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AbonoController extends Controller
{
    public function store(StoreAbonoRequest $request, Venta $venta): RedirectResponse
    {
        if ($venta->esAnulada()) {
            return redirect()->route('ventas.show', $venta)
                ->with('error', 'Esta venta fue anulada y no admite abonos.');
        }

        if (! $venta->esFiada() || $venta->cliente_id === null) {
            return redirect()->route('ventas.show', $venta)
                ->with('error', 'Solo se pueden registrar abonos en ventas fiadas.');
        }

        DB::transaction(function () use ($request, $venta) {
            // Bloqueo de la venta y del cliente para que el saldo quede consistente.
            $venta = Venta::lockForUpdate()->findOrFail($venta->id);
            $cliente = Cliente::lockForUpdate()->findOrFail($venta->cliente_id);

            $pendiente = $venta->saldoPendiente();
            $monto = round((float) $request->monto, 2);

            // Regla de negocio 9: el abono no puede superar el saldo pendiente de la venta.
            if ($pendiente <= 0.005) {
                throw ValidationException::withMessages([
                    'monto' => 'Esta venta ya está pagada en su totalidad.',
                ]);
            }

            if ($monto > round($pendiente, 2) + 0.005) {
                throw ValidationException::withMessages([
                    'monto' => 'El abono supera el saldo pendiente de la venta ($'.
                        number_format($pendiente, 0, ',', '.').').',
                ]);
            }

            Abono::create([
                'venta_id' => $venta->id,
                'user_id' => $request->user()->id,
                'fecha' => now()->toDateString(),
                'monto' => $monto,
                'metodo_pago' => $request->metodo_pago,
                'observacion' => $request->observacion,
            ]);

            // Regla de negocio 10: el saldo del cliente disminuye con cada abono.
            $cliente->update(['saldo' => max(0, round((float) $cliente->saldo - $monto, 2))]);

            $restante = round($pendiente - $monto, 2);

            $venta->update([
                'estado' => $restante <= 0.005 ? Venta::ESTADO_PAGADA : Venta::ESTADO_PARCIAL,
            ]);
        });

        return redirect()->route('ventas.show', $venta)
            ->with('success', 'Abono registrado correctamente.');
    }
}
