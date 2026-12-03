<x-app-layout>
    <x-slot name="header">
        {{ __('Panel principal') }}
    </x-slot>

    @php
        $nombre = explode(' ', auth()->user()->name)[0] ?? '';
        $hora = now()->hour;
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
    @endphp

    <div class="max-w-7xl mx-auto space-y-8">

        <!-- Encabezado -->
        <section class="relative overflow-hidden rounded-3xl border border-slate-900/5 bg-gradient-to-br from-primary-100/35 via-bg-200 to-accent-100/25 p-6 sm:p-8 shadow-card">
            <div class="absolute inset-0 dot-grid opacity-60 pointer-events-none"></div>
            <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-primary-200/20 blur-3xl pointer-events-none"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center gap-6">
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-primary-300 font-medium">{{ $saludo }}, {{ $nombre }}</p>
                    <h2 class="font-display text-3xl sm:text-4xl font-extrabold mt-1 leading-tight">
                        @if ($ventasHoyCantidad > 0)
                            Hoy llevan <span class="text-primary-300">{{ $ventasHoyCantidad }} {{ $ventasHoyCantidad === 1 ? 'venta' : 'ventas' }}</span>
                        @else
                            Todo listo para el primer cliente del día
                        @endif
                    </h2>
                    <p class="mt-2 text-text-200">
                        Ventas de hoy por <span class="cifra text-text-100 font-semibold">${{ number_format($ventasHoyTotal, 0, ',', '.') }}</span>
                        @if ($carteraPendiente > 0)
                            · Por cobrar a <span class="text-sol-200 font-semibold">{{ $clientesConDeuda }}</span> {{ $clientesConDeuda === 1 ? 'cliente' : 'clientes' }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('ventas.create') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-primary-100 hover:bg-primary-200 font-semibold text-sm shadow-lg shadow-primary-100/30 transition text-white">
                        <x-icon name="plus" class="w-4 h-4" /> Nueva venta
                    </a>
                    <a href="{{ route('clientes.index') }}"
                       class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-slate-900/5 hover:bg-slate-900/10 ring-1 ring-slate-900/10 font-semibold text-sm transition">
                        <x-icon name="users" class="w-4 h-4" /> Fiado y cartera
                    </a>
                </div>
            </div>
        </section>

        <!-- Indicadores -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-stat label="Ventas de hoy" :value="$ventasHoyCantidad" icon="receipt" tono="emerald"
                    :detalle="'$ '.number_format($ventasHoyTotal, 0, ',', '.').' vendidos'" />
            <x-stat label="Cartera fiada" :value="'$ '.number_format($carteraPendiente, 0, ',', '.')" icon="wallet" tono="sol"
                    :detalle="$clientesConDeuda.' '.($clientesConDeuda === 1 ? 'cliente debe' : 'clientes deben')" />
            <x-stat label="Productos activos" :value="$productosActivos" icon="box" tono="sky"
                    :detalle="$productosStockBajo.' con stock bajo'" />
            <x-stat label="Por reponer" :value="$productosStockBajo" icon="alert" :tono="$productosStockBajo > 0 ? 'coral' : 'emerald'"
                    detalle="Stock igual o menor al mínimo" />
        </section>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

            <!-- Últimas ventas -->
            <x-card class="xl:col-span-2">
                <x-slot name="header">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display font-semibold text-lg">Últimas ventas</h3>
                        <a href="{{ route('ventas.index') }}" class="text-xs font-medium text-accent-200 hover:text-text-100 inline-flex items-center gap-1">
                            Ver todas <x-icon name="arrow" class="w-3.5 h-3.5" />
                        </a>
                    </div>
                </x-slot>

                <div class="overflow-x-auto -mx-5">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                                <th class="py-2 px-5 font-medium">Venta</th>
                                <th class="py-2 pe-4 font-medium">Fecha</th>
                                <th class="py-2 pe-4 font-medium">Cliente</th>
                                <th class="py-2 pe-4 font-medium">Pago</th>
                                <th class="py-2 px-5 font-medium text-end">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-900/5">
                            @forelse ($ultimasVentas as $venta)
                                <tr class="hover:bg-slate-900/[0.03] transition">
                                    <td class="py-3 px-5">
                                        <a href="{{ route('ventas.show', $venta) }}" class="font-semibold text-text-100 hover:text-primary-300">#{{ $venta->id }}</a>
                                    </td>
                                    <td class="py-3 pe-4 text-text-200">{{ $venta->fecha->format('d/m/Y') }}</td>
                                    <td class="py-3 pe-4 text-text-200">{{ $venta->cliente->nombre ?? 'Mostrador' }}</td>
                                    <td class="py-3 pe-4">
                                        @if ($venta->esAnulada())
                                            <x-badge variant="danger">Anulada</x-badge>
                                        @elseif ($venta->tipo_venta === 'fiado')
                                            <x-badge variant="warning">Fiado</x-badge>
                                        @else
                                            <x-badge variant="success">Contado</x-badge>
                                        @endif
                                    </td>
                                    <td class="py-3 px-5 text-end cifra font-semibold text-text-100">${{ number_format($venta->total, 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-text-200">
                                        Aún no hay ventas registradas.
                                        <a href="{{ route('ventas.create') }}" class="block mt-2 text-primary-300 hover:text-text-100 font-medium">Registrar la primera venta</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-card>

            <!-- Mayores deudores -->
            <x-card>
                <x-slot name="header">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display font-semibold text-lg">Quién debe más</h3>
                        <a href="{{ route('clientes.index', ['con_saldo' => 1]) }}" class="text-xs font-medium text-accent-200 hover:text-text-100">Ver todos</a>
                    </div>
                </x-slot>

                <ul class="space-y-4">
                    @forelse ($mayoresDeudores as $cliente)
                        @php
                            $uso = $cliente->limite_credito > 0 ? min(100, ($cliente->saldo / $cliente->limite_credito) * 100) : 100;
                            $claseBarra = $uso >= 90 ? 'critico' : ($uso >= 60 ? 'alto' : '');
                        @endphp
                        <li>
                            <a href="{{ route('clientes.show', $cliente) }}" class="block group">
                                <div class="flex items-center justify-between gap-3 text-sm">
                                    <span class="font-medium text-text-100 truncate group-hover:text-primary-300">{{ $cliente->nombre }}</span>
                                    <span class="cifra font-semibold text-sol-200 shrink-0">${{ number_format($cliente->saldo, 0, ',', '.') }}</span>
                                </div>
                                <div class="barra-cupo mt-2"><span class="{{ $claseBarra }}" style="width: {{ $uso }}%"></span></div>
                                <p class="mt-1 text-[11px] text-text-200">{{ round($uso) }}% del cupo usado</p>
                            </a>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-text-200">Nadie tiene saldo pendiente. ¡Buen trabajo!</li>
                    @endforelse
                </ul>
            </x-card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Por reponer -->
            <x-card>
                <x-slot name="header">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-display font-semibold text-lg">Por reponer</h3>
                            <p class="text-xs text-text-200">Stock igual o menor al mínimo definido</p>
                        </div>
                        <a href="{{ route('productos.index', ['stock_bajo' => 1]) }}" class="text-xs font-medium text-accent-200 hover:text-text-100">Ver productos</a>
                    </div>
                </x-slot>

                <ul class="divide-y divide-slate-900/5">
                    @forelse ($stockBajo as $producto)
                        <li class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="font-medium text-text-100 truncate">{{ $producto->nombre }}</p>
                                <p class="text-xs text-text-200">{{ $producto->categoria?->nombre ?? 'Sin categoría' }}</p>
                            </div>
                            <div class="text-end shrink-0">
                                <span class="inline-flex items-center rounded-lg bg-rose-500/15 text-rose-700 px-2.5 py-1 text-sm font-bold">{{ $producto->stock_actual }}</span>
                                <p class="text-[11px] text-text-200 mt-1">mínimo {{ $producto->stock_minimo }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm text-text-200">Todos los productos tienen existencias suficientes.</li>
                    @endforelse
                </ul>
            </x-card>

            <!-- Accesos rápidos -->
            <x-card title="Accesos rápidos">
                <div class="grid grid-cols-2 gap-3">
                    @foreach ([
                        ['ventas.create', 'Nueva venta', 'cart', 'emerald'],
                        ['clientes.create', 'Nuevo cliente', 'users', 'sky'],
                        ['compras.create', 'Registrar entrada', 'inbox', 'sky'],
                        ['reportes.index', 'Descargar reportes', 'download', 'sol'],
                    ] as [$ruta, $texto, $icono, $tono])
                        @if ($ruta !== 'reportes.index' || auth()->user()->isAdmin())
                            <a href="{{ route($ruta) }}"
                               class="group rounded-2xl p-4 bg-slate-900/[0.03] hover:bg-slate-900/[0.07] ring-1 ring-slate-900/5 hover:ring-slate-900/15 transition">
                                <span class="grid place-items-center w-10 h-10 rounded-xl mb-3 ring-1 ring-slate-900/10
                                    {{ $tono === 'emerald' ? 'bg-emerald-400/15 text-emerald-700' : '' }}
                                    {{ $tono === 'sky' ? 'bg-sky-400/15 text-sky-700' : '' }}
                                    {{ $tono === 'sol' ? 'bg-amber-400/15 text-amber-700' : '' }}">
                                    <x-icon :name="$icono" class="w-5 h-5" />
                                </span>
                                <p class="font-semibold text-sm text-text-100">{{ $texto }}</p>
                                <p class="text-xs text-text-200 mt-0.5 inline-flex items-center gap-1 group-hover:text-primary-300">
                                    Abrir <x-icon name="arrow" class="w-3 h-3" />
                                </p>
                            </a>
                        @endif
                    @endforeach
                </div>
            </x-card>
        </div>
    </div>
</x-app-layout>
