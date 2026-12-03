<?php

namespace App\Http\Controllers;

use App\Models\Abono;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cierre de caja de un día: cuánto entró por cada medio de pago y cuánto efectivo debería haber.
 * No guarda nada: es una consulta para comparar con el dinero contado.
 */
class CajaController extends Controller
{
    /** @var array<string, string> */
    public const METODOS = [
        'efectivo' => 'Efectivo',
        'transferencia' => 'Transferencia',
        'otro' => 'Otro',
    ];

    public function index(Request $request): View
    {
        $datos = $request->validate([
            'fecha' => ['nullable', 'date'],
            'efectivo_contado' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ]);

        $fecha = Carbon::parse($datos['fecha'] ?? now())->toDateString();

        $ventas = Venta::with('cliente')
            ->vigentes()
            ->whereDate('fecha', $fecha)
            ->orderBy('id')
            ->get();

        $contado = $ventas->where('tipo_venta', Venta::TIPO_CONTADO);
        $fiado = $ventas->where('tipo_venta', Venta::TIPO_FIADO);
        $abonos = Abono::whereDate('fecha', $fecha)->get();

        // Las ventas de contado sin medio registrado (datos anteriores) cuentan como efectivo.
        $porMetodo = [];

        foreach (array_keys(self::METODOS) as $metodo) {
            $cobradoContado = round((float) $contado
                ->filter(fn (Venta $v) => ($v->metodo_pago ?? 'efectivo') === $metodo)
                ->sum('total'), 2);
            $cobradoAbonos = round((float) $abonos->where('metodo_pago', $metodo)->sum('monto'), 2);

            $porMetodo[$metodo] = [
                'contado' => $cobradoContado,
                'abonos' => $cobradoAbonos,
                'total' => round($cobradoContado + $cobradoAbonos, 2),
            ];
        }

        $efectivoEsperado = $porMetodo['efectivo']['total'];
        $efectivoContado = $datos['efectivo_contado'] ?? null;

        return view('caja.index', [
            'fecha' => $fecha,
            'metodos' => self::METODOS,
            'porMetodo' => $porMetodo,
            'ventas' => $ventas,
            'contadoCantidad' => $contado->count(),
            'fiadoCantidad' => $fiado->count(),
            'fiadoTotal' => round((float) $fiado->sum('total'), 2),
            'abonosTotal' => round((float) $abonos->sum('monto'), 2),
            'anuladasCantidad' => Venta::where('estado', Venta::ESTADO_ANULADA)->whereDate('fecha', $fecha)->count(),
            'efectivoEsperado' => $efectivoEsperado,
            'efectivoContado' => $efectivoContado,
            'diferencia' => $efectivoContado !== null
                ? round((float) $efectivoContado - $efectivoEsperado, 2)
                : null,
        ]);
    }
}
