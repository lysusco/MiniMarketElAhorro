<?php

namespace App\Http\Controllers;

use App\Reportes\CarteraReporte;
use App\Reportes\Exportador;
use App\Reportes\InventarioReporte;
use App\Reportes\VentasReporte;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    private const TIPOS = ['ventas', 'cartera', 'inventario'];

    private const FORMATOS = ['pdf', 'xlsx', 'csv'];

    /**
     * Página "Reportes": un solo formulario para elegir el reporte, las fechas y el formato.
     */
    public function index(Request $request): View
    {
        [$desde, $hasta] = $this->periodo($request);

        return view('reportes.index', [
            'desde' => $desde->toDateString(),
            'hasta' => $hasta->toDateString(),
            'tipoInicial' => in_array($request->query('tipo'), self::TIPOS, true) ? $request->query('tipo') : 'ventas',
        ]);
    }

    /**
     * Botón "Generar reporte": valida lo elegido y descarga el archivo.
     */
    public function generar(Request $request): Response|StreamedResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(self::TIPOS)],
            'formato' => ['required', Rule::in(self::FORMATOS)],
        ], [
            'tipo.required' => 'Elige qué reporte quieres generar.',
            'tipo.in' => 'El reporte elegido no existe.',
            'formato.required' => 'Elige el formato del archivo.',
            'formato.in' => 'El formato elegido no es válido.',
        ]);

        return $this->descargar($request, $datos['tipo'], $datos['formato']);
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
