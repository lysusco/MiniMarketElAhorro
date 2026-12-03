<x-app-layout>
    <x-slot name="header">
        {{ __('Caja del día') }}
    </x-slot>

    @php
        $efectivoContadoTexto = $efectivoContado !== null ? (string) $efectivoContado : '';
        $cuadra = $diferencia !== null && abs($diferencia) < 0.5;
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">

        <form method="GET" action="{{ route('caja.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div>
                <x-input-label for="fecha" :value="__('Día')" />
                <x-input id="fecha" name="fecha" type="date" class="mt-1 block" :value="$fecha" />
            </div>
            <x-button-primary class="py-2.5">Ver día</x-button-primary>
        </form>

        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-stat label="Efectivo esperado" :value="'$ '.number_format($efectivoEsperado, 0, ',', '.')" icon="money" tono="emerald"
                    detalle="Contado en efectivo más abonos en efectivo" />
            <x-stat label="Ventas de contado" :value="'$ '.number_format($porMetodo['efectivo']['contado'] + $porMetodo['transferencia']['contado'] + $porMetodo['otro']['contado'], 0, ',', '.')"
                    icon="receipt" tono="sky" :detalle="$contadoCantidad.' '.($contadoCantidad === 1 ? 'venta' : 'ventas')" />
            <x-stat label="Fiado del día" :value="'$ '.number_format($fiadoTotal, 0, ',', '.')" icon="wallet" tono="sol"
                    :detalle="$fiadoCantidad.' '.($fiadoCantidad === 1 ? 'venta a crédito' : 'ventas a crédito')" />
            <x-stat label="Abonos recibidos" :value="'$ '.number_format($abonosTotal, 0, ',', '.')" icon="check" tono="emerald" />
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div class="lg:col-span-2 bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-900/5">
                    <h3 class="font-display font-semibold text-lg">Cobrado por medio de pago</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-bg-100/50">
                            <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                                <th class="py-3 px-5 font-medium">Medio</th>
                                <th class="py-3 pe-4 font-medium text-end">Ventas de contado</th>
                                <th class="py-3 pe-4 font-medium text-end">Abonos</th>
                                <th class="py-3 px-5 font-medium text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/5">
                            @foreach ($metodos as $clave => $etiqueta)
                                <tr>
                                    <td class="py-3 px-5 text-text-100">{{ $etiqueta }}</td>
                                    <td class="py-3 pe-4 text-end cifra text-text-200">${{ number_format($porMetodo[$clave]['contado'], 0, ',', '.') }}</td>
                                    <td class="py-3 pe-4 text-end cifra text-text-200">${{ number_format($porMetodo[$clave]['abonos'], 0, ',', '.') }}</td>
                                    <td class="py-3 px-5 text-end cifra font-semibold text-text-100">${{ number_format($porMetodo[$clave]['total'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Arqueo -->
            <form method="GET" action="{{ route('caja.index') }}" class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card p-5 space-y-4">
                <input type="hidden" name="fecha" value="{{ $fecha }}">
                <div>
                    <h3 class="font-display font-semibold text-lg">Arqueo de efectivo</h3>
                    <p class="text-xs text-text-200 mt-1">Cuenta el efectivo de la caja y escríbelo para compararlo con lo esperado.</p>
                </div>

                <div>
                    <x-input-label for="efectivo_contado" :value="__('Efectivo contado')" />
                    <x-input id="efectivo_contado" name="efectivo_contado" type="number" min="0" step="100" class="mt-1 block w-full" :value="$efectivoContadoTexto" />
                    <x-input-error :messages="$errors->get('efectivo_contado')" class="mt-2" />
                </div>

                <div class="flex justify-between text-sm">
                    <span class="text-text-200">Esperado</span>
                    <span class="cifra">$ {{ number_format($efectivoEsperado, 0, ',', '.') }}</span>
                </div>

                @if ($diferencia !== null)
                    <div class="rounded-xl p-3 text-sm {{ $cuadra ? 'bg-primary-100/15 text-primary-300' : ($diferencia < 0 ? 'bg-rose-500/15 text-rose-700' : 'bg-amber-400/15 text-sol-200') }}">
                        <p class="text-xs">Diferencia</p>
                        <p class="cifra text-lg font-bold">{{ $diferencia >= 0 ? '+' : '−' }}$ {{ number_format(abs($diferencia), 0, ',', '.') }}</p>
                        <p class="text-xs mt-1">
                            @if ($cuadra) Cuadra. @elseif ($diferencia < 0) Faltan pesos en la caja. @else Sobran pesos en la caja. @endif
                        </p>
                    </div>
                @endif

                <x-button-primary class="w-full justify-center py-2.5">Calcular</x-button-primary>
            </form>
        </section>

        <section class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-900/5 flex items-center justify-between gap-4">
                <h3 class="font-display font-semibold text-lg">Ventas del día</h3>
                <span class="text-xs text-text-200">{{ $anuladasCantidad }} {{ $anuladasCantidad === 1 ? 'anulada' : 'anuladas' }} ese día (no suman)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-bg-100/50">
                        <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                            <th class="py-3 px-5 font-medium">Venta</th>
                            <th class="py-3 pe-4 font-medium">Cliente</th>
                            <th class="py-3 pe-4 font-medium">Pago</th>
                            <th class="py-3 pe-4 font-medium">Medio</th>
                            <th class="py-3 px-5 font-medium text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-900/5">
                        @forelse ($ventas as $venta)
                            <tr class="hover:bg-slate-900/[0.03]">
                                <td class="py-3 px-5">
                                    <a href="{{ route('ventas.show', $venta) }}" class="font-semibold hover:text-primary-300">#{{ $venta->id }}</a>
                                </td>
                                <td class="py-3 pe-4 text-text-100">{{ $venta->cliente->nombre ?? 'Mostrador' }}</td>
                                <td class="py-3 pe-4">
                                    @if ($venta->esFiada())
                                        <x-badge variant="warning">Fiado</x-badge>
                                    @else
                                        <x-badge variant="success">Contado</x-badge>
                                    @endif
                                </td>
                                <td class="py-3 pe-4 text-text-200">{{ $venta->esFiada() ? '—' : ucfirst($venta->metodo_pago ?? 'efectivo') }}</td>
                                <td class="py-3 px-5 text-end cifra font-semibold text-text-100">${{ number_format($venta->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-text-200">No hay ventas registradas en este día.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
