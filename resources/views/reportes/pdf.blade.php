<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $reporte['titulo'] }}</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0F1C2E; }
        .encabezado { background: #0F1C2E; color: #ffffff; padding: 14px 18px; }
        .marca { font-size: 15px; font-weight: bold; color: #6EE7B7; letter-spacing: 1px; }
        .titulo { font-size: 20px; font-weight: bold; margin-top: 2px; }
        .meta { font-size: 9px; color: #C7D2E0; margin-top: 4px; }
        .resumen { width: 100%; margin: 14px 0 6px 0; border-collapse: separate; border-spacing: 8px 0; }
        .resumen td { background: #EEF6F3; border-radius: 4px; padding: 9px 10px; width: 33%; }
        .resumen .etiqueta { font-size: 8px; color: #475569; text-transform: uppercase; }
        .resumen .valor { font-size: 15px; font-weight: bold; color: #0F1C2E; margin-top: 3px; }
        h2 { font-size: 11px; margin: 16px 0 6px 0; color: #0F766E; text-transform: uppercase; letter-spacing: 0.5px; }
        table.datos { width: 100%; border-collapse: collapse; }
        table.datos th { background: #0F766E; color: #ffffff; text-align: left; padding: 5px 6px; font-size: 8.5px; }
        table.datos td { padding: 4px 6px; border-bottom: 0.5px solid #D6E2DF; font-size: 8.5px; }
        table.datos tr:nth-child(even) td { background: #F6FAF9; }
        .num { text-align: right; white-space: nowrap; }
        .pie { margin-top: 14px; font-size: 7.5px; color: #64748B; }
    </style>
</head>
<body>
    <div class="encabezado">
        <div class="marca">EL AHORRO · MINIMERCADO</div>
        <div class="titulo">{{ $reporte['titulo'] }}</div>
        <div class="meta">Generado el {{ now()->format('d/m/Y') }} a las {{ now()->format('H:i') }}</div>
    </div>

    <table class="resumen">
        <tr>
            @foreach ($reporte['resumen'] as $indicador)
                <td>
                    <div class="etiqueta">{{ $indicador['etiqueta'] }}</div>
                    <div class="valor">{{ \App\Reportes\Exportador::formatear($indicador['valor'], $indicador['formato']) }}</div>
                </td>
            @endforeach
        </tr>
    </table>

    @foreach ($reporte['tablas'] as $titulo => $tabla)
        <h2>{{ $titulo }}</h2>
        <table class="datos">
            <thead>
                <tr>
                    @foreach ($tabla['encabezados'] as $indice => $encabezado)
                        <th class="{{ isset($tabla['formatos'][$indice]) ? 'num' : '' }}">{{ $encabezado }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tabla['filas'] as $fila)
                    <tr>
                        @foreach ($fila as $indice => $celda)
                            <td class="{{ isset($tabla['formatos'][$indice]) ? 'num' : '' }}">
                                {{ \App\Reportes\Exportador::formatear($celda, $tabla['formatos'][$indice] ?? null) }}
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($tabla['encabezados']) }}" style="text-align:center; padding: 12px;">Sin registros para este reporte.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endforeach

    <p class="pie">Los valores de inventario se calculan a costo (precio de compra). Documento generado por el sistema de inventario y ventas.</p>
</body>
</html>
