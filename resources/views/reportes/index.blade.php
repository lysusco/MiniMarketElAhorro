<x-app-layout>
    <x-slot name="header">
        {{ __('Reportes') }}
    </x-slot>

    @php
        // Los tres reportes: clave, nombre y explicación corta.
        $tipos = [
            'ventas' => ['Ventas por fecha', 'Contado y fiado del período, con resumen por día, detalle y productos vendidos. Las anuladas no suman.'],
            'cartera' => ['Cartera de clientes', 'Quién debe, cuánto debe y en qué ventas fiadas. Muestra la cartera al día.'],
            'inventario' => ['Inventario valorizado', 'Existencias, precios, mínimos y estado de cada producto, con su valor a costo.'],
        ];

        // Formatos de archivo: clave, nombre y explicación corta.
        $formatos = [
            'pdf' => ['PDF', 'Para imprimir o compartir'],
            'xlsx' => ['Excel', 'Hojas editables (.xlsx)'],
            'csv' => ['CSV', 'Para abrir en cualquier hoja de cálculo'],
        ];

        $nombresTipo = collect($tipos)->map(fn ($t) => $t[0])->all();
        $nombresFormato = collect($formatos)->map(fn ($f) => $f[0])->all();
    @endphp

    <div class="max-w-4xl mx-auto space-y-6">

        <p class="text-sm text-text-200">
            Elige qué reporte necesitas, las fechas si aplica y el formato. Luego pulsa
            <span class="text-text-100 font-semibold">Generar reporte</span>.
        </p>

        <form method="GET" action="{{ route('reportes.generar') }}"
              x-data="{
                  tipo: @js(old('tipo', $tipoInicial)),
                  formato: @js(old('formato', 'pdf')),
                  desde: @js(old('desde', $desde)),
                  hasta: @js(old('hasta', $hasta)),
                  nombresTipo: @js($nombresTipo),
                  nombresFormato: @js($nombresFormato),
              }"
              class="bg-bg-200 border border-slate-900/5 rounded-3xl shadow-card p-6 sm:p-8 space-y-8">

            <!-- 1. ¿Qué reporte? -->
            <fieldset class="space-y-3">
                <legend class="text-sm font-semibold text-text-100 mb-3">1. ¿Qué reporte necesitas?</legend>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @foreach ($tipos as $valor => [$nombre, $detalle])
                        <label class="cursor-pointer">
                            <input type="radio" name="tipo" value="{{ $valor }}" x-model="tipo" class="peer sr-only">
                            <span class="block h-full rounded-2xl p-4 bg-bg-100/60 ring-1 ring-slate-900/10 transition hover:bg-bg-100 peer-checked:ring-2 peer-checked:ring-primary-300 peer-checked:bg-primary-100/15">
                                <span class="block font-semibold text-text-100">{{ $nombre }}</span>
                                <span class="block text-xs text-text-200 mt-1">{{ $detalle }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('tipo')" />
            </fieldset>

            <!-- 2. ¿De qué fechas? (solo para ventas por fecha) -->
            <fieldset x-show="tipo === 'ventas'" x-cloak class="space-y-3">
                <legend class="text-sm font-semibold text-text-100 mb-3">2. ¿De qué fechas?</legend>
                <div class="grid grid-cols-2 gap-3 max-w-md">
                    <div>
                        <x-input-label for="desde" :value="__('Desde')" />
                        <x-input id="desde" name="desde" type="date" x-model="desde" class="mt-1 block w-full" />
                    </div>
                    <div>
                        <x-input-label for="hasta" :value="__('Hasta')" />
                        <x-input id="hasta" name="hasta" type="date" x-model="hasta" class="mt-1 block w-full" />
                    </div>
                </div>
                <x-input-error :messages="$errors->get('hasta')" />
            </fieldset>

            <p x-show="tipo !== 'ventas'" x-cloak class="text-sm text-text-200">
                Este reporte muestra la situación actual de la tienda, así que no necesita fechas.
            </p>

            <!-- 3. ¿En qué formato? -->
            <fieldset class="space-y-3">
                <legend class="text-sm font-semibold text-text-100 mb-3">3. ¿En qué formato?</legend>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($formatos as $valor => [$nombre, $detalle])
                        <label class="cursor-pointer">
                            <input type="radio" name="formato" value="{{ $valor }}" x-model="formato" class="peer sr-only">
                            <span class="block h-full rounded-2xl p-4 bg-bg-100/60 ring-1 ring-slate-900/10 transition hover:bg-bg-100 peer-checked:ring-2 peer-checked:ring-sky-300 peer-checked:bg-sky-400/10">
                                <span class="block font-semibold text-text-100">{{ $nombre }}</span>
                                <span class="block text-xs text-text-200 mt-1">{{ $detalle }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('formato')" />
            </fieldset>

            <!-- Resumen antes de generar -->
            <div class="rounded-2xl bg-bg-100/60 ring-1 ring-slate-900/5 p-4 text-sm text-text-200">
                Vas a generar <span class="text-text-100 font-semibold" x-text="nombresTipo[tipo]"></span>
                <span x-show="tipo === 'ventas'" x-cloak>
                    del <span class="text-text-100 font-semibold" x-text="desde"></span>
                    al <span class="text-text-100 font-semibold" x-text="hasta"></span>
                </span>
                en formato <span class="text-text-100 font-semibold" x-text="nombresFormato[formato]"></span>.
            </div>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl py-4 bg-primary-100 hover:bg-primary-200 text-white font-semibold shadow-lg shadow-primary-100/25 transition">
                <x-icon name="download" class="w-5 h-5" /> Generar reporte
            </button>
        </form>

        <p class="text-xs text-text-200">
            El CSV usa punto y coma (;) como separador y coma para los decimales, para que Excel en configuración de Colombia lo abra directamente en columnas.
            Los datos son los del momento en que generas el reporte.
        </p>
    </div>
</x-app-layout>
