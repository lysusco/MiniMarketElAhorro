<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Muestra el panel principal con los indicadores del minimercado.
     */
    public function __invoke(Request $request): View
    {
        $hoy = now()->toDateString();
        $ventasHoy = Venta::vigentes()->whereDate('fecha', $hoy);

        return view('dashboard', [
            'productosActivos' => Producto::where('activo', true)->count(),
            'productosStockBajo' => Producto::where('activo', true)
                ->whereColumn('stock_actual', '<=', 'stock_minimo')
                ->count(),
            'ventasHoyCantidad' => (clone $ventasHoy)->count(),
            'ventasHoyTotal' => (float) (clone $ventasHoy)->sum('total'),
            'carteraPendiente' => (float) Cliente::where('activo', true)->sum('saldo'),
            'clientesConDeuda' => Cliente::where('saldo', '>', 0)->count(),
            'ultimasVentas' => Venta::with(['cliente', 'user'])->latest('id')->take(5)->get(),
            // Productos que requieren reposición (RF-11).
            'stockBajo' => Producto::with('categoria')
                ->where('activo', true)
                ->whereColumn('stock_actual', '<=', 'stock_minimo')
                ->orderBy('stock_actual')
                ->take(5)
                ->get(),
            // Clientes con más saldo pendiente.
            'mayoresDeudores' => Cliente::where('saldo', '>', 0)
                ->orderByDesc('saldo')
                ->take(5)
                ->get(),
        ]);
    }
}
