<?php

namespace App\Reportes;

use App\Models\Producto;

/**
 * Inventario valorizado a costo, con estado de existencias por producto.
 */
class InventarioReporte
{
    /**
     * @return array{titulo: string, archivo: string, resumen: array<int, array<string, mixed>>, tablas: array<string, array<string, mixed>>}
     */
    public static function datos(): array
    {
        $productos = Producto::with('categoria:id,nombre')
            ->get()
            ->sortBy(fn (Producto $p) => mb_strtolower(($p->categoria?->nombre ?? 'zzz').'|'.$p->nombre))
            ->values();

        $activos = $productos->where('activo', true);

        $filas = $productos->map(function (Producto $p) {
            $stock = (int) $p->stock_actual;
            $minimo = (int) $p->stock_minimo;

            $estado = match (true) {
                ! $p->activo => 'Inactivo',
                $stock <= 0 => 'Agotado',
                $stock <= $minimo => 'Stock bajo',
                default => 'Disponible',
            };

            return [
                $p->codigo,
                $p->nombre,
                $p->categoria?->nombre ?? '—',
                (float) $p->precio_compra,
                (float) $p->precio_venta,
                $stock,
                $minimo,
                $estado,
                round($stock * (float) $p->precio_compra, 2),
            ];
        })->all();

        $valorInventario = round($activos->sum(fn (Producto $p) => $p->stock_actual * (float) $p->precio_compra), 2);

        return [
            'titulo' => 'Inventario',
            'archivo' => 'inventario-'.now()->format('Y-m-d'),
            'resumen' => [
                ['etiqueta' => 'Productos activos', 'valor' => $activos->count(), 'formato' => 'entero'],
                ['etiqueta' => 'Unidades en stock', 'valor' => (int) $activos->sum('stock_actual'), 'formato' => 'entero'],
                ['etiqueta' => 'Valor a costo', 'valor' => $valorInventario, 'formato' => 'moneda'],
                ['etiqueta' => 'Stock bajo o agotado', 'valor' => $activos->filter(fn (Producto $p) => $p->enStockBajo())->count(), 'formato' => 'entero'],
            ],
            'tablas' => [
                'Inventario' => [
                    'encabezados' => ['Código', 'Producto', 'Categoría', 'Precio compra', 'Precio venta', 'Stock', 'Stock mínimo', 'Estado', 'Valor a costo'],
                    'filas' => $filas,
                    'formatos' => [3 => 'moneda', 4 => 'moneda', 5 => 'entero', 6 => 'entero', 8 => 'moneda'],
                ],
            ],
        ];
    }
}
