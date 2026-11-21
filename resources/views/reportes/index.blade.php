<x-app-layout>
    <x-slot name="header">
        {{ __('Reportes') }}
    </x-slot>

    @php
        $formatos = [
            ['pdf', 'PDF', 'Para imprimir o compartir'],
            ['xlsx', 'Excel', 'Hojas editables (.xlsx)'],
            ['csv', 'CSV', 'Compatible con cualquier hoja de cálculo'],
        ];
    @endphp

    <div class="max-w-7xl mx-auto grid grid-cols-1 xl:grid-cols-2 gap-6">

        <!-- Ventas por fecha -->
        <section id="ventas-por-fecha" class="scroll-mt-28 xl:col-span-2 relative overflow-hidden rounded-3xl border border-white/5 bg-gradient-to-br from-sky-400/15 via-bg-200 to-bg-200 p-7 shadow-card">
            <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-sky-300/10 blur-3xl pointer-events-none"></div>
            <div class="relative grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
                <div>
                    <span class="grid place-items-center w-12 h-12 rounded-2xl bg-sky-400/15 text-sky-300 ring-1 ring-sky-300/30 mb-5">
                        <x-icon name="receipt" class="w-6 h-6" />
                    </span>
                    <h2 class="font-display text-2xl font-bold">Ventas por fecha</h2>
                    <p class="text-sm text-text-200 mt-1">Contado y fiado de un período, con los productos más vendidos. Las anuladas no suman.</p>

                    <form method="GET" action="{{ route('reportes.index') }}" class="mt-5 grid grid-cols-2 gap-3">
                        <div>
                            <x-input-label for="desde" :value="__('Desde')" />
                            <x-input id="desde" name="desde" type="date" class="mt-1 block w-full" :value="$desde" />
                        </div>
                        <div>
                            <x-input-label for="hasta" :value="__('Hasta')" />
                            <x-input id="hasta" name="hasta" type="date" class="mt-1 block w-full" :value="$hasta" />
                        </div>
                        <x-button-primary class="col-span-2 justify-center py-2.5 normal-case tracking-normal text-sm">Actualizar período</x-button-primary>
                        <x-input-error :messages="$errors->get('hasta')" class="col-span-2" />
                    </form>
                </div>

                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($formatos as [$formato, $etiqueta, $ayuda])
                        <a href="{{ route('reportes.descargar', ['tipo' => 'ventas', 'formato' => $formato, 'desde' => $desde, 'hasta' => $hasta]) }}"
                           class="group rounded-2xl bg-bg-100/60 ring-1 ring-white/10 p-4 hover:ring-sky-300/50 hover:bg-bg-100 transition">
                            <x-icon name="download" class="w-5 h-5 text-sky-300 group-hover:-translate-y-0.5 transition" />
                            <p class="font-semibold mt-3">{{ $etiqueta }}</p>
                            <p class="text-[11px] text-text-200 mt-0.5">{{ $ayuda }}</p>
                            <p class="text-[11px] text-sky-200/80 mt-2">{{ $desde }} → {{ $hasta }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Cartera -->
        <section id="cartera" class="scroll-mt-28 relative overflow-hidden rounded-3xl border border-white/5 bg-gradient-to-br from-sol-100/20 via-bg-200 to-bg-200 p-7 shadow-card">
            <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-sol-100/15 blur-3xl pointer-events-none"></div>
            <div class="relative">
                <span class="grid place-items-center w-12 h-12 rounded-2xl bg-amber-400/15 text-amber-300 ring-1 ring-amber-300/30 mb-5">
                    <x-icon name="wallet" class="w-6 h-6" />
                </span>
                <h2 class="font-display text-2xl font-bold">Cartera de fiados</h2>
                <p class="text-sm text-text-200 mt-1">Quién debe, cuánto debe y en qué ventas. Reemplaza el cuaderno de fiados.</p>

                <div class="grid grid-cols-2 gap-4 mt-6">
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-white/5 p-4">
                        <p class="text-xs text-text-200">Por cobrar</p>
                        <p class="cifra text-2xl font-bold text-sol-200 mt-1">${{ number_format($carteraTotal, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-white/5 p-4">
                        <p class="text-xs text-text-200">Clientes con deuda</p>
                        <p class="cifra text-2xl font-bold mt-1">{{ $clientesConDeuda }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-6">
                    @foreach ($formatos as [$formato, $etiqueta, $ayuda])
                        <a href="{{ route('reportes.descargar', ['tipo' => 'cartera', 'formato' => $formato]) }}"
                           class="group rounded-2xl bg-bg-100/60 ring-1 ring-white/10 p-4 hover:ring-amber-300/50 hover:bg-bg-100 transition">
                            <x-icon name="download" class="w-5 h-5 text-amber-300 group-hover:-translate-y-0.5 transition" />
                            <p class="font-semibold mt-3">{{ $etiqueta }}</p>
                            <p class="text-[11px] text-text-200 mt-0.5">{{ $ayuda }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Inventario -->
        <section class="relative overflow-hidden rounded-3xl border border-white/5 bg-gradient-to-br from-primary-100/20 via-bg-200 to-bg-200 p-7 shadow-card">
            <div class="absolute -right-16 -top-16 w-56 h-56 rounded-full bg-primary-200/15 blur-3xl pointer-events-none"></div>
            <div class="relative">
                <span class="grid place-items-center w-12 h-12 rounded-2xl bg-emerald-400/15 text-emerald-300 ring-1 ring-emerald-300/30 mb-5">
                    <x-icon name="box" class="w-6 h-6" />
                </span>
                <h2 class="font-display text-2xl font-bold">Inventario valorizado</h2>
                <p class="text-sm text-text-200 mt-1">Existencias, precios, estado de cada producto y su valor a costo.</p>

                <div class="grid grid-cols-2 gap-4 mt-6">
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-white/5 p-4">
                        <p class="text-xs text-text-200">Productos activos</p>
                        <p class="cifra text-2xl font-bold text-primary-300 mt-1">{{ $productosActivos }}</p>
                    </div>
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-white/5 p-4">
                        <p class="text-xs text-text-200">Incluye</p>
                        <p class="text-sm text-text-100 mt-2">Stock, mínimos y estado</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-6">
                    @foreach ($formatos as [$formato, $etiqueta, $ayuda])
                        <a href="{{ route('reportes.descargar', ['tipo' => 'inventario', 'formato' => $formato]) }}"
                           class="group rounded-2xl bg-bg-100/60 ring-1 ring-white/10 p-4 hover:ring-primary-300/50 hover:bg-bg-100 transition">
                            <x-icon name="download" class="w-5 h-5 text-primary-300 group-hover:-translate-y-0.5 transition" />
                            <p class="font-semibold mt-3">{{ $etiqueta }}</p>
                            <p class="text-[11px] text-text-200 mt-0.5">{{ $ayuda }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

        <p class="xl:col-span-2 text-xs text-text-200">
            El CSV usa punto y coma (;) como separador y coma para los decimales, para que Excel en configuración de Colombia lo abra directamente en columnas.
            Los reportes se generan con los datos del momento de la descarga.
        </p>
    </div>
</x-app-layout>
