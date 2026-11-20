<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibo #{{ $venta->id }} · El Ahorro</title>
    <style>
        body { font-family: "Courier New", Courier, monospace; background: #eef2f5; color: #111; margin: 0; padding: 24px; }
        .recibo { width: 300px; margin: 0 auto; background: #fff; padding: 18px; box-shadow: 0 2px 12px rgba(0, 0, 0, .08); position: relative; }
        h1 { font-size: 15px; text-align: center; margin: 0 0 4px; letter-spacing: 1px; }
        .centro { text-align: center; font-size: 11px; }
        .linea { border-top: 1px dashed #777; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        td { padding: 2px 0; vertical-align: top; }
        .derecha { text-align: right; }
        .total td { font-size: 15px; font-weight: bold; padding-top: 4px; }
        .info { font-size: 12px; line-height: 1.5; }
        .anulada { position: absolute; top: 42%; left: 50%; transform: translate(-50%, -50%) rotate(-18deg); color: rgba(225, 29, 72, .8); border: 3px solid rgba(225, 29, 72, .8); padding: 4px 12px; font-size: 22px; font-weight: bold; letter-spacing: 2px; }
        .acciones { text-align: center; margin: 18px 0 0; font-family: Arial, sans-serif; }
        .acciones button { padding: 9px 18px; border-radius: 8px; border: 0; background: #059669; color: #fff; font-weight: 600; cursor: pointer; }
        @media print {
            body { background: #fff; padding: 0; }
            .recibo { box-shadow: none; width: 100%; }
            .acciones { display: none; }
        }
    </style>
</head>
<body>
@php
    $abonado = (float) $venta->abonos->sum('monto');
    $pendiente = max(0, (float) $venta->total - $abonado);
@endphp

<div class="recibo">
    @if ($venta->esAnulada())
        <div class="anulada">ANULADA</div>
    @endif

    <h1>MINIMERCADO EL AHORRO</h1>
    <div class="centro">Recibo de venta #{{ $venta->id }}<br>{{ $venta->fecha->format('d/m/Y') }}</div>

    <div class="linea"></div>
    <div class="info">
        Cliente: {{ $venta->cliente?->nombre ?? 'Mostrador' }}<br>
        @if ($venta->cliente)
            Identificación: {{ $venta->cliente->identificacion }}<br>
        @endif
        Pago: {{ $venta->esFiada() ? 'Fiado' : 'Contado · '.ucfirst($venta->metodo_pago ?? 'efectivo') }}<br>
        Atendió: {{ $venta->user->name ?? '—' }}
    </div>

    <div class="linea"></div>
    <table>
        @foreach ($venta->detalles as $detalle)
            <tr>
                <td colspan="2">{{ $detalle->producto->nombre ?? 'Producto eliminado' }}</td>
            </tr>
            <tr>
                <td>{{ $detalle->cantidad }} x ${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                <td class="derecha">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>

    <div class="linea"></div>
    <table>
        <tr class="total">
            <td>TOTAL</td>
            <td class="derecha">${{ number_format($venta->total, 0, ',', '.') }}</td>
        </tr>
        @if ($venta->esFiada() && ! $venta->esAnulada())
            <tr>
                <td>Abonado</td>
                <td class="derecha">${{ number_format($abonado, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Saldo pendiente</td>
                <td class="derecha">${{ number_format($pendiente, 0, ',', '.') }}</td>
            </tr>
        @endif
    </table>

    @if ($venta->esAnulada())
        <div class="linea"></div>
        <div class="info">Anulada: {{ $venta->motivo_anulacion ?? '—' }}</div>
    @endif

    <div class="linea"></div>
    <div class="centro">Gracias por tu compra.<br>Este recibo no es factura electrónica.</div>
</div>

<div class="acciones">
    <button type="button" onclick="window.print()">Imprimir</button>
</div>
</body>
</html>
