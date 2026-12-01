<?php

namespace App\Reportes;

use App\Models\Abono;
use App\Models\DetalleVenta;
use App\Models\Venta;
use Carbon\Carbon;

/**
 * Ventas de un período: resumen por día, detalle de cada venta y productos vendidos.
 * Las ventas anuladas no suman; solo se cuentan aparte.
 */
class VentasReporte
{
    /**
     * @return array{titulo: string, archivo: string, resumen: array<int, array<string, mixed>>, tablas: array<string, array<string, mixed>>}
     */
    public static function datos(Carbon $desde, Carbon $hasta): array
    {
        $inicio = $desde->toDateString();
        $fin = $hasta->toDateString();

        $ventas = Venta::with(['cliente', 'detalles.producto'])
            ->vigentes()
            ->whereDate('fecha', '>=', $inicio)->whereDate('fecha', '<=', $fin)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $anuladas = Venta::where('estado', Venta::ESTADO_ANULADA)
            ->whereDate('fecha', '>=', $inicio)->whereDate('fecha', '<=', $fin)
            ->count();

        $abonos = (float) Abono::whereDate('fecha', '>=', $inicio)->whereDate('fecha', '<=', $fin)->sum('monto');

        $porDia = $ventas
            ->groupBy(fn (Venta $v) => $v->fecha->format('Y-m-d'))
            ->map(function ($grupo, $dia) {
                return [
                    Carbon::parse($dia)->format('d/m/Y'),
                    $grupo->count(),
                    round((float) $grupo->where('tipo_venta', Venta::TIPO_CONTADO)->sum('total'), 2),
                    round((float) $grupo->where('tipo_venta', Venta::TIPO_FIADO)->sum('total'), 2),
                    round((float) $grupo->sum('total'), 2),
                ];
            })
            ->values()
            ->all();

        $detalle = $ventas
            ->map(fn (Venta $v) => [
                '#'.$v->id,
                $v->fecha->format('d/m/Y'),
                $v->cliente?->nombre ?? 'Mostrador',
                $v->detalles
                    ->map(fn (DetalleVenta $d) => ($d->producto?->nombre ?? 'Producto eliminado').' x'.$d->cantidad)
                    ->implode(', '),
                $v->esFiada() ? 'Fiado' : 'Contado',
                $v->esFiada() ? '—' : ucfirst($v->metodo_pago ?? 'efectivo'),
                ucfirst($v->estado),
                (float) $v->total,
            ])
            ->values()
            ->all();

        $productos = DetalleVenta::with('producto.categoria')
            ->whereIn('venta_id', $ventas->pluck('id'))
            ->get()
            ->groupBy('producto_id')
            ->map(function ($lineas) {
                $producto = $lineas->first()->producto;

                return [
                    $producto?->nombre ?? 'Producto eliminado',
                    $producto?->categoria?->nombre ?? '—',
                    (int) $lineas->sum('cantidad'),
                    round((float) $lineas->sum('subtotal'), 2),
                ];
            })
            ->sortByDesc(fn (array $fila) => $fila[3])
            ->values()
            ->all();

        return [
            'titulo' => 'Ventas del '.$desde->format('d/m/Y').' al '.$hasta->format('d/m/Y'),
            'archivo' => 'ventas-'.$inicio.'_'.$fin,
            'resumen' => [
                ['etiqueta' => 'Total vendido', 'valor' => round((float) $ventas->sum('total'), 2), 'formato' => 'moneda'],
                ['etiqueta' => 'Contado', 'valor' => round((float) $ventas->where('tipo_venta', Venta::TIPO_CONTADO)->sum('total'), 2), 'formato' => 'moneda'],
                ['etiqueta' => 'Fiado', 'valor' => round((float) $ventas->where('tipo_venta', Venta::TIPO_FIADO)->sum('total'), 2), 'formato' => 'moneda'],
                ['etiqueta' => 'Abonos recibidos', 'valor' => round($abonos, 2), 'formato' => 'moneda'],
                ['etiqueta' => 'Número de ventas', 'valor' => $ventas->count(), 'formato' => 'entero'],
                ['etiqueta' => 'Anuladas en el período', 'valor' => $anuladas, 'formato' => 'entero'],
            ],
            'tablas' => [
                'Resumen por día' => [
                    'encabezados' => ['Fecha', 'Ventas', 'Contado', 'Fiado', 'Total'],
                    'filas' => $porDia,
                    'formatos' => [1 => 'entero', 2 => 'moneda', 3 => 'moneda', 4 => 'moneda'],
                ],
                'Detalle de ventas' => [
                    'encabezados' => ['Venta', 'Fecha', 'Cliente', 'Productos', 'Pago', 'Medio', 'Estado', 'Total'],
                    'filas' => $detalle,
                    'formatos' => [7 => 'moneda'],
                ],
                'Productos vendidos' => [
                    'encabezados' => ['Producto', 'Categoría', 'Unidades', 'Total'],
                    'filas' => $productos,
                    'formatos' => [2 => 'entero', 3 => 'moneda'],
                ],
            ],
        ];
    }
}
