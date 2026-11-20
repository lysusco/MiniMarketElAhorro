<?php

namespace App\Http\Controllers;

use App\Http\Requests\AnularVentaRequest;
use App\Http\Requests\StoreVentaRequest;
use App\Models\Cliente;
use App\Models\DetalleVenta;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VentaController extends Controller
{
    public function index(Request $request): View
    {
        $ventas = Venta::with(['cliente', 'user'])
            ->when($request->filled('tipo'), fn ($q) => $q->where('tipo_venta', $request->tipo))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->latest('fecha')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('ventas.index', compact('ventas'));
    }

    public function create(): View
    {
        $productos = Producto::with('categoria:id,nombre')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(fn (Producto $p) => [
                'id' => $p->id,
                'codigo' => $p->codigo,
                'nombre' => $p->nombre,
                'categoria' => $p->categoria?->nombre ?? 'Sin categoría',
                'precio' => (float) $p->precio_venta,
                'stock' => (int) $p->stock_actual,
            ])
            ->values();

        $clientes = Cliente::where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(fn (Cliente $c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'identificacion' => $c->identificacion,
                'limite' => (float) $c->limite_credito,
                'saldo' => (float) $c->saldo,
            ])
            ->values();

        // Permite abrir la venta desde la ficha de un cliente (?cliente=ID) y dejarlo seleccionado.
        $clienteInicial = request()->integer('cliente') ?: null;

        // La fecha es hoy por defecto; se puede retroceder unos días (un fiado olvidado).
        $fechaMinima = today()->subDays(StoreVentaRequest::DIAS_RETROACTIVOS)->toDateString();
        $fechaMaxima = today()->toDateString();

        return view('ventas.create', compact('productos', 'clientes', 'clienteInicial', 'fechaMinima', 'fechaMaxima'));
    }

    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $esFiado = $request->tipo_venta === Venta::TIPO_FIADO;
        $fecha = $request->validated('fecha') ?? now()->toDateString();
        // Las ventas fiadas no tienen medio de pago; en contado, si no llega, es efectivo.
        $metodoPago = $esFiado ? null : ($request->validated('metodo_pago') ?? 'efectivo');

        // Si un mismo producto llega repetido, se suman las cantidades.
        $cantidades = collect($request->items)
            ->groupBy('producto_id')
            ->map(fn ($grupo) => (int) $grupo->sum('cantidad'));

        $venta = DB::transaction(function () use ($request, $cantidades, $esFiado, $fecha, $metodoPago) {
            // Bloqueo de filas para evitar que dos ventas simultáneas descuenten el mismo stock.
            $productos = Producto::whereIn('id', $cantidades->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0.0;

            foreach ($cantidades as $productoId => $cantidad) {
                $producto = $productos->get($productoId);

                if (! $producto || ! $producto->activo) {
                    throw ValidationException::withMessages([
                        'items' => 'Uno de los productos ya no está disponible para la venta.',
                    ]);
                }

                if ($producto->stock_actual < $cantidad) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuficiente de {$producto->nombre}: solo hay {$producto->stock_actual} unidad(es).",
                    ]);
                }

                $total += $cantidad * (float) $producto->precio_venta;
            }

            $total = round($total, 2);

            $cliente = null;

            if ($esFiado) {
                $cliente = Cliente::lockForUpdate()->findOrFail($request->cliente_id);

                if (! $cliente->activo) {
                    throw ValidationException::withMessages([
                        'cliente_id' => 'Este cliente está inactivo y no puede comprar fiado.',
                    ]);
                }

                // Regla de negocio 6: saldo actual + nueva venta no puede superar el límite.
                $saldoProyectado = (float) $cliente->saldo + $total;

                if ($saldoProyectado > (float) $cliente->limite_credito) {
                    $disponible = max(0, (float) $cliente->limite_credito - (float) $cliente->saldo);

                    throw ValidationException::withMessages([
                        'cliente_id' => 'La venta supera el cupo de crédito de '.$cliente->nombre.
                            '. Saldo actual: $'.number_format((float) $cliente->saldo, 0, ',', '.').
                            ', cupo disponible: $'.number_format($disponible, 0, ',', '.').'.',
                    ]);
                }
            }

            $venta = Venta::create([
                'cliente_id' => $cliente?->id,
                'user_id' => $request->user()->id,
                'fecha' => $fecha,
                'tipo_venta' => $esFiado ? Venta::TIPO_FIADO : Venta::TIPO_CONTADO,
                'metodo_pago' => $metodoPago,
                'subtotal' => $total,
                'descuento' => 0,
                'total' => $total,
                'estado' => $esFiado ? Venta::ESTADO_PENDIENTE : Venta::ESTADO_PAGADA,
            ]);

            foreach ($cantidades as $productoId => $cantidad) {
                $producto = $productos->get($productoId);
                $precio = (float) $producto->precio_venta;

                DetalleVenta::create([
                    'venta_id' => $venta->id,
                    'producto_id' => $producto->id,
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precio,
                    'subtotal' => round($cantidad * $precio, 2),
                ]);

                $producto->decrement('stock_actual', $cantidad);

                MovimientoInventario::create([
                    'producto_id' => $producto->id,
                    'user_id' => $request->user()->id,
                    'compra_id' => null,
                    'venta_id' => $venta->id,
                    'tipo' => MovimientoInventario::TIPO_SALIDA,
                    'cantidad' => $cantidad,
                    'fecha' => $fecha,
                    'observacion' => "Salida por venta #{$venta->id}",
                ]);
            }

            if ($cliente) {
                $cliente->update(['saldo' => (float) $cliente->saldo + $total]);
            }

            return $venta;
        });

        return redirect()->route('ventas.show', $venta)
            ->with('success', $venta->esFiada()
                ? 'Venta fiada registrada. El saldo del cliente fue actualizado.'
                : 'Venta de contado registrada.');
    }

    public function show(Venta $venta): View
    {
        $venta->load(['cliente', 'user', 'detalles.producto', 'abonos.user', 'anuladaPor']);

        return view('ventas.show', compact('venta'));
    }

    /**
     * Anula una venta: devuelve el stock, descuenta la deuda del cliente si era fiada
     * y deja la venta como anulada (no se borra, para conservar el historial).
     */
    public function anular(AnularVentaRequest $request, Venta $venta): RedirectResponse
    {
        $this->authorize('anular', $venta);

        $this->validarSinAbonos($venta);

        DB::transaction(function () use ($request, $venta) {
            $venta = Venta::lockForUpdate()->findOrFail($venta->id);
            $this->validarSinAbonos($venta);

            foreach ($venta->detalles()->get() as $detalle) {
                $producto = Producto::lockForUpdate()->findOrFail($detalle->producto_id);
                $producto->increment('stock_actual', $detalle->cantidad);

                MovimientoInventario::create([
                    'producto_id' => $producto->id,
                    'user_id' => $request->user()->id,
                    'compra_id' => null,
                    'venta_id' => $venta->id,
                    'tipo' => MovimientoInventario::TIPO_ENTRADA,
                    'cantidad' => $detalle->cantidad,
                    'fecha' => now()->toDateString(),
                    'observacion' => "Anulación de venta #{$venta->id}",
                ]);
            }

            if ($venta->esFiada() && $venta->cliente_id) {
                $cliente = Cliente::lockForUpdate()->findOrFail($venta->cliente_id);
                $cliente->update([
                    'saldo' => max(0, round((float) $cliente->saldo - (float) $venta->total, 2)),
                ]);
            }

            $venta->update([
                'estado' => Venta::ESTADO_ANULADA,
                'motivo_anulacion' => $request->validated('motivo'),
                'anulada_por' => $request->user()->id,
                'anulada_at' => now(),
            ]);
        });

        return redirect()->route('ventas.show', $venta)
            ->with('success', 'Venta anulada. El stock y el saldo del cliente quedaron revertidos.');
    }

    /**
     * Recibo imprimible de la venta.
     */
    public function recibo(Venta $venta): View
    {
        $venta->load(['cliente', 'user', 'detalles.producto', 'abonos']);

        return view('ventas.recibo', compact('venta'));
    }

    /**
     * Una venta con abonos no se anula: primero habría que revertir esos pagos.
     */
    private function validarSinAbonos(Venta $venta): void
    {
        if ($venta->abonos()->exists()) {
            throw ValidationException::withMessages([
                'motivo' => 'Esta venta tiene abonos registrados, así que no se puede anular.',
            ]);
        }
    }
}
