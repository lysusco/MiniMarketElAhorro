<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Producto;
use App\Reportes\CarteraReporte;
use App\Reportes\Exportador;
use App\Reportes\InventarioReporte;
use App\Reportes\VentasReporte;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    private const TIPOS = ['cartera', 'inventario', 'ventas'];

    private const FORMATOS = ['pdf', 'xlsx', 'csv'];

    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->periodo($request);

        return view('reportes.index', [
            'clientesConDeuda' => Cliente::where('saldo', '>', 0)->count(),
            'carteraTotal' => (float) Cliente::sum('saldo'),
            'productosActivos' => Producto::where('activo', true)->count(),
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
        ]);
    }

    public function descargar(Request $request, string $tipo, string $formato): Response|StreamedResponse
    {
        abort_unless(in_array($tipo, self::TIPOS, true), 404);
        abort_unless(in_array($formato, self::FORMATOS, true), 404);

        $reporte = match ($tipo) {
            'cartera' => CarteraReporte::datos(),
            'inventario' => InventarioReporte::datos(),
            'ventas' => $this->reporteVentas($request),
        };

        return match ($formato) {
            'pdf' => Exportador::pdf($reporte),
            'xlsx' => Exportador::xlsx($reporte),
            'csv' => Exportador::csv($reporte),
        };
    }

    private function reporteVentas(Request $request): array
    {
        [$desde, $hasta] = $this->periodo($request);

        return VentasReporte::datos($desde, $hasta);
    }

    /**
     * Período del reporte de ventas: por defecto, el mes en curso hasta hoy.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function periodo(Request $request): array
    {
        $datos = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $datos += ['desde' => null, 'hasta' => null];

        $desde = $datos['desde'] ? Carbon::parse($datos['desde'])->startOfDay() : now()->startOfMonth()->startOfDay();
        $hasta = $datos['hasta'] ? Carbon::parse($datos['hasta'])->startOfDay() : now()->startOfDay();

        if ($hasta->lt($desde)) {
            throw ValidationException::withMessages([
                'hasta' => 'La fecha final no puede ser anterior a la inicial.',
            ]);
        }

        return [$desde, $hasta];
    }
}
