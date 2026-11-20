<?php

namespace App\Reportes;

use App\Models\Cliente;
use App\Models\Venta;

/**
 * Cartera de fiados: lo que deben los clientes, por cliente y por venta.
 */
class CarteraReporte
{
    /**
     * @return array{titulo: string, archivo: string, resumen: array<int, array<string, mixed>>, tablas: array<string, array<string, mixed>>}
     */
    public static function datos(): array
    {
        $pendientes = Venta::with('cliente')
            ->vigentes()->where('tipo_venta', Venta::TIPO_FIADO)
            ->withSum('abonos', 'monto')
            ->get()
            ->map(function (Venta $venta) {
                $abonado = round((float) ($venta->abonos_sum_monto ?? 0), 2);
                $venta->setAttribute('saldo_venta', round((float) $venta->total - $abonado, 2));
                $venta->setAttribute('abonado_venta', $abonado);

                return $venta;
            })
            ->filter(fn (Venta $venta) => $venta->saldo_venta > 0.005)
            ->values();

        $pendientesPorCliente = $pendientes->groupBy('cliente_id');

        $clientes = Cliente::where('saldo', '>', 0)
            ->orderByDesc('saldo')
            ->get();

        $filasResumen = $clientes->map(function (Cliente $cliente) use ($pendientesPorCliente) {
            $ventasCliente = $pendientesPorCliente->get($cliente->id, collect());

            return [
                $cliente->nombre,
                $cliente->identificacion,
                $cliente->telefono ?? '—',
                (float) $cliente->limite_credito,
                (float) $cliente->saldo,
                (float) $cliente->limite_credito - (float) $cliente->saldo,
                $ventasCliente->count(),
                $ventasCliente->max('fecha')?->format('d/m/Y') ?? '—',
            ];
        })->values()->all();

        $filasDetalle = $pendientes
            ->sortBy(fn (Venta $v) => mb_strtolower(($v->cliente?->nombre ?? '').'|'.$v->fecha->format('Y-m-d')))
            ->map(fn (Venta $v) => [
                $v->cliente?->nombre ?? '—',
                '#'.$v->id,
                $v->fecha->format('d/m/Y'),
                (float) $v->total,
                $v->abonado_venta,
                $v->saldo_venta,
            ])
            ->values()
            ->all();

        $saldoTotal = (float) $clientes->sum('saldo');

        return [
            'titulo' => 'Cartera de fiados',
            'archivo' => 'cartera-fiados-'.now()->format('Y-m-d'),
            'resumen' => [
                ['etiqueta' => 'Saldo total por cobrar', 'valor' => $saldoTotal, 'formato' => 'moneda'],
                ['etiqueta' => 'Clientes con deuda', 'valor' => $clientes->count(), 'formato' => 'entero'],
                ['etiqueta' => 'Fiados pendientes', 'valor' => $pendientes->count(), 'formato' => 'entero'],
            ],
            'tablas' => [
                'Resumen por cliente' => [
                    'encabezados' => ['Cliente', 'Identificación', 'Teléfono', 'Límite de crédito', 'Saldo pendiente', 'Crédito disponible', 'Fiados pendientes', 'Último fiado'],
                    'filas' => $filasResumen,
                    'formatos' => [3 => 'moneda', 4 => 'moneda', 5 => 'moneda', 6 => 'entero'],
                ],
                'Detalle de fiados' => [
                    'encabezados' => ['Cliente', 'Venta', 'Fecha', 'Total', 'Abonado', 'Saldo pendiente'],
                    'filas' => $filasDetalle,
                    'formatos' => [3 => 'moneda', 4 => 'moneda', 5 => 'moneda'],
                ],
            ],
        ];
    }
}
