<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('ventas.index') }}" class="text-text-200 hover:text-text-100 shrink-0" aria-label="Volver al historial">
                    <x-icon name="arrow" class="w-5 h-5 rotate-180" />
                </a>
                <span class="truncate">Venta #{{ $venta->id }}</span>
            </div>
            <a href="{{ route('ventas.recibo', $venta) }}" target="_blank" rel="noopener"
               class="shrink-0 inline-flex items-center gap-2 text-xs font-semibold px-3 py-2 rounded-xl bg-slate-900/5 ring-1 ring-slate-900/10 hover:bg-slate-900/10 transition">
                <x-icon name="receipt" class="w-4 h-4" /> Recibo
            </a>
        </div>
    </x-slot>

    @php
        $saldo = $venta->esAnulada() ? 0.0 : max(0, (float) $venta->saldoPendiente());
        $abonado = (float) $venta->total - $saldo;
        $uso = $venta->cliente && (float) $venta->cliente->limite_credito > 0
            ? min(100, ((float) $venta->cliente->saldo / (float) $venta->cliente->limite_credito) * 100)
            : 0;
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">

        @if ($venta->esAnulada())
            <div class="rounded-2xl bg-rose-500/10 ring-1 ring-rose-400/30 p-5 flex items-start gap-4">
                <x-icon name="ban" class="w-6 h-6 text-rose-700 shrink-0 mt-0.5" />
                <div class="text-sm">
                    <p class="font-semibold text-rose-700">Esta venta fue anulada</p>
                    <p class="text-text-200 mt-1">Motivo: {{ $venta->motivo_anulacion ?? '—' }}</p>
                    <p class="text-xs text-text-200 mt-1">
                        Por {{ $venta->anuladaPor->name ?? '—' }}@if ($venta->anulada_at) el {{ $venta->anulada_at->format('d/m/Y H:i') }}@endif.
                        El stock volvió al inventario{{ $venta->esFiada() ? ' y la deuda del cliente se descontó' : '' }}.
                    </p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

            <!-- Detalle de productos -->
            <div class="lg:col-span-2 space-y-6">
                <section class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-900/5 flex items-center justify-between">
                        <h3 class="font-display font-semibold text-lg">Productos</h3>
                        <span class="text-xs text-text-200">{{ $venta->detalles->sum('cantidad') }} unidades</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead class="bg-bg-100/50">
                                <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                                    <th class="py-3 px-5 font-medium">Producto</th>
                                    <th class="py-3 pe-4 font-medium text-end">Cant.</th>
                                    <th class="py-3 pe-4 font-medium text-end">Precio</th>
                                    <th class="py-3 px-5 font-medium text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/5">
                                @foreach ($venta->detalles as $detalle)
                                    <tr>
                                        <td class="py-3 px-5 text-text-100">{{ $detalle->producto->nombre ?? 'Producto eliminado' }}</td>
                                        <td class="py-3 pe-4 text-end text-text-200">{{ $detalle->cantidad }}</td>
                                        <td class="py-3 pe-4 text-end text-text-200">${{ number_format($detalle->precio_unitario, 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-end cifra text-text-100">${{ number_format($detalle->subtotal, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t border-slate-900/10">
                                <tr>
                                    <td colspan="3" class="py-4 px-5 text-end text-text-200">Total</td>
                                    <td class="py-4 px-5 text-end cifra text-xl font-bold text-primary-300">${{ number_format($venta->total, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                @if ($venta->esFiada())
                    <section class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card overflow-hidden">
                        <div class="px-5 py-4 border-b border-slate-900/5">
                            <h3 class="font-display font-semibold text-lg">Abonos</h3>
                        </div>
                        <ul class="divide-y divide-slate-900/5">
                            @forelse ($venta->abonos->sortByDesc('id') as $abono)
                                <li class="px-5 py-3 flex items-center justify-between gap-4 text-sm">
                                    <div class="min-w-0">
                                        <p class="text-text-100 font-medium">${{ number_format($abono->monto, 0, ',', '.') }} <span class="text-text-200 font-normal">· {{ ucfirst($abono->metodo_pago) }}</span></p>
                                        <p class="text-xs text-text-200 truncate">{{ $abono->fecha->format('d/m/Y') }} · {{ $abono->user->name ?? '—' }}@if ($abono->observacion) · {{ $abono->observacion }} @endif</p>
                                    </div>
                                    <x-icon name="check" class="w-4 h-4 text-primary-300 shrink-0" />
                                </li>
                            @empty
                                <li class="px-5 py-8 text-center text-sm text-text-200">Esta venta aún no tiene abonos.</li>
                            @endforelse
                        </ul>
                    </section>
                @endif
            </div>

            <!-- Resumen y acciones -->
            <div class="space-y-6">
                <section class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        @if ($venta->esFiada())
                            <x-badge variant="warning">Venta fiada</x-badge>
                        @else
                            <x-badge variant="success">Contado</x-badge>
                        @endif
                        <span class="text-xs text-text-200">{{ $venta->fecha->format('d/m/Y') }}</span>
                    </div>

                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-text-200">Cliente</dt>
                            <dd class="text-end">
                                @if ($venta->cliente)
                                    <a href="{{ route('clientes.show', $venta->cliente) }}" class="text-text-100 hover:text-primary-300 font-medium">{{ $venta->cliente->nombre }}</a>
                                @else
                                    <span class="text-text-100">Mostrador</span>
                                @endif
                            </dd>
                        </div>
                        @if (! $venta->esFiada())
                            <div class="flex justify-between gap-4">
                                <dt class="text-text-200">Medio de pago</dt>
                                <dd class="text-text-100">{{ ucfirst($venta->metodo_pago ?? 'efectivo') }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4">
                            <dt class="text-text-200">Registró</dt>
                            <dd class="text-text-100">{{ $venta->user->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-text-200">Estado</dt>
                            <dd>
                                @switch ($venta->estado)
                                    @case('pagada') <x-badge variant="success">Pagada</x-badge> @break
                                    @case('parcial') <x-badge variant="info">Abonada</x-badge> @break
                                    @case('anulada') <x-badge variant="danger">Anulada</x-badge> @break
                                    @default <x-badge variant="warning">Pendiente</x-badge>
                                @endswitch
                            </dd>
                        </div>
                    </dl>

                    @if ($venta->esFiada() && ! $venta->esAnulada())
                        <div class="rounded-2xl bg-bg-100 ring-1 ring-slate-900/5 p-4 space-y-3">
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div>
                                    <p class="text-[11px] text-text-200">Total</p>
                                    <p class="cifra text-sm font-semibold">${{ number_format($venta->total, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-text-200">Abonado</p>
                                    <p class="cifra text-sm font-semibold text-primary-300">${{ number_format($abonado, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-text-200">Debe</p>
                                    <p class="cifra text-sm font-semibold text-sol-200">${{ number_format($saldo, 0, ',', '.') }}</p>
                                </div>
                            </div>
                        </div>

                        @if ($saldo > 0.005)
                            <form method="POST" action="{{ route('ventas.abonos.store', $venta) }}" class="space-y-3 pt-2 border-t border-slate-900/5"
                                  x-data="{ monto: '{{ number_format($saldo, 2, '.', '') }}' }">
                                @csrf
                                <p class="text-xs font-semibold uppercase tracking-wider text-text-200 pt-2">Registrar abono</p>

                                <div>
                                    <x-input-label for="monto" :value="__('Valor recibido')" />
                                    <div class="mt-1 flex gap-2">
                                        <x-input id="monto" name="monto" type="number" step="0.01" min="0.01" max="{{ $saldo }}" x-model="monto" required class="flex-1 w-full" />
                                        <button type="button" @click="monto = '{{ number_format($saldo, 2, '.', '') }}'"
                                                class="px-3 rounded-md bg-slate-900/5 ring-1 ring-slate-900/10 text-xs font-semibold text-text-100 hover:bg-slate-900/10 whitespace-nowrap">Pagar todo</button>
                                    </div>
                                    <x-input-error :messages="$errors->get('monto')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="metodo_pago" :value="__('Medio de pago')" />
                                    <select id="metodo_pago" name="metodo_pago" required
                                            class="mt-1 block w-full rounded-md bg-bg-100 border-slate-900/10 text-text-100 focus:border-primary-300 focus:ring-primary-300">
                                        <option value="efectivo">Efectivo</option>
                                        <option value="transferencia">Transferencia</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                    <x-input-error :messages="$errors->get('metodo_pago')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="observacion" :value="__('Observación (opcional)')" />
                                    <x-input id="observacion" name="observacion" type="text" maxlength="200" class="mt-1 block w-full" />
                                </div>

                                <x-button-primary class="w-full justify-center py-3">Guardar abono</x-button-primary>
                            </form>
                        @else
                            <p class="text-sm text-primary-300 text-center pt-2">Esta venta ya está pagada en su totalidad.</p>
                        @endif
                    @endif
                </section>

                @can('anular', $venta)
                    <section class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card p-5 space-y-4">
                        <h3 class="font-display font-semibold">Anular venta</h3>

                        @if ($venta->abonos->isNotEmpty())
                            <p class="text-xs text-text-200">Esta venta tiene abonos registrados, así que no se puede anular.</p>
                        @else
                            <p class="text-xs text-text-200">
                                Devuelve los productos al inventario{{ $venta->esFiada() ? ' y descuenta la deuda del cliente' : '' }}.
                                La venta queda como anulada en el historial; no se borra.
                            </p>
                            <form method="POST" action="{{ route('ventas.anular', $venta) }}" class="space-y-3"
                                  onsubmit="return confirm('¿Anular la venta #{{ $venta->id }}? Esta acción no se puede deshacer.')">
                                @csrf
                                <div>
                                    <x-input-label for="motivo" :value="__('Motivo de la anulación')" />
                                    <x-input id="motivo" name="motivo" type="text" maxlength="255" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('motivo')" class="mt-2" />
                                </div>
                                <button type="submit"
                                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-semibold bg-rose-600/80 hover:bg-rose-600 text-white transition">
                                    Anular venta
                                </button>
                            </form>
                        @endif
                    </section>
                @endcan

                @if ($venta->cliente)
                    <a href="{{ route('clientes.show', $venta->cliente) }}"
                       class="flex items-center justify-between rounded-2xl bg-bg-200 border border-slate-900/5 p-5 hover:border-slate-900/15 transition">
                        <div>
                            <p class="text-xs text-text-200">Saldo total del cliente</p>
                            <p class="cifra text-xl font-bold text-sol-200">${{ number_format($venta->cliente->saldo, 0, ',', '.') }}</p>
                            <div class="barra-cupo mt-3 w-40"><span class="{{ $uso >= 90 ? 'critico' : ($uso >= 60 ? 'alto' : '') }}" style="width: {{ $uso }}%"></span></div>
                        </div>
                        <x-icon name="arrow" class="w-5 h-5 text-text-200" />
                    </a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
