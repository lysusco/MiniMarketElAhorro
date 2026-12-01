<x-app-layout>
    <x-slot name="header">
        {{ __('Nueva venta') }}
    </x-slot>

    <div class="max-w-7xl mx-auto"
         x-data="posVenta(@js($productos), @js($clientes), @js($clienteInicial))">

        <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">

            <!-- Catálogo -->
            <section class="xl:col-span-3 space-y-4">
                <div class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <x-icon name="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-text-200 pointer-events-none" />
                        <input type="search" x-model="busqueda" placeholder="Buscar por nombre o código…"
                               class="w-full rounded-xl bg-bg-200 border-slate-900/10 text-text-100 placeholder:text-text-200/60 pl-10 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                    </div>
                    <select x-model="categoria"
                            class="rounded-xl bg-bg-200 border-slate-900/10 text-text-100 py-2.5 focus:border-primary-300 focus:ring-primary-300 sm:max-w-[14rem]">
                        <option value="">Todas las categorías</option>
                        <template x-for="cat in categorias" :key="cat">
                            <option :value="cat" x-text="cat"></option>
                        </template>
                    </select>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 gap-3 max-h-[68vh] overflow-y-auto pr-1">
                    <template x-for="p in productosFiltrados" :key="p.id">
                        <button type="button" @click="agregar(p)" :disabled="p.stock <= 0"
                                class="group text-left rounded-2xl bg-bg-200 border border-slate-900/5 p-4 shadow-card transition hover:-translate-y-0.5 hover:border-primary-300/40 disabled:opacity-40 disabled:hover:translate-y-0 disabled:cursor-not-allowed">
                            <p class="text-[11px] uppercase tracking-wider text-text-200 truncate" x-text="p.categoria"></p>
                            <p class="font-semibold text-text-100 leading-snug mt-1 line-clamp-2" x-text="p.nombre"></p>
                            <div class="mt-4 flex items-end justify-between gap-2">
                                <span class="cifra text-lg font-bold text-primary-300" x-text="money(p.precio)"></span>
                                <span class="text-[11px] rounded-full px-2 py-0.5 whitespace-nowrap"
                                      :class="p.stock <= 0 ? 'bg-rose-500/15 text-rose-700' : 'bg-slate-900/5 text-text-200'"
                                      x-text="p.stock <= 0 ? 'Agotado' : 'Stock ' + p.stock"></span>
                            </div>
                        </button>
                    </template>

                    <p x-show="productosFiltrados.length === 0" class="col-span-full py-12 text-center text-text-200">
                        No hay productos que coincidan con la búsqueda.
                    </p>
                </div>
            </section>

            <!-- Ticket -->
            <aside class="xl:col-span-2 xl:sticky xl:top-28">
                <form method="POST" action="{{ route('ventas.store') }}"
                      class="bg-bg-200 border border-slate-900/5 rounded-3xl shadow-card overflow-hidden">
                    @csrf

                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-900/5">
                        <h3 class="font-display font-semibold text-lg">Ticket</h3>
                        <span class="text-xs text-text-200" x-text="carrito.length + (carrito.length === 1 ? ' producto' : ' productos')"></span>
                    </div>

                    <!-- Tipo de pago -->
                    <div class="p-5 space-y-4 border-b border-slate-900/5">
                        <div class="grid grid-cols-2 gap-1.5 p-1.5 rounded-2xl bg-bg-100">
                            <label class="cursor-pointer">
                                <input type="radio" name="tipo_venta" value="contado" x-model="tipo" class="peer sr-only">
                                <span class="flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-semibold text-text-200 transition peer-checked:bg-primary-100 peer-checked:text-white peer-checked:shadow-lg peer-checked:shadow-primary-100/30">
                                    <x-icon name="money" class="w-4 h-4" /> Contado
                                </span>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="tipo_venta" value="fiado" x-model="tipo" class="peer sr-only">
                                <span class="flex items-center justify-center gap-2 rounded-xl py-2.5 text-sm font-semibold text-text-200 transition peer-checked:bg-sol-100 peer-checked:text-slate-900 peer-checked:shadow-lg peer-checked:shadow-amber-500/30">
                                    <x-icon name="wallet" class="w-4 h-4" /> Fiado
                                </span>
                            </label>
                        </div>

                        <!-- Fecha y medio de pago -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium uppercase tracking-wider text-text-200 mb-1">Fecha</label>
                                <input type="date" name="fecha" value="{{ $fechaMaxima }}" min="{{ $fechaMinima }}" max="{{ $fechaMaxima }}"
                                       class="w-full rounded-xl bg-bg-100 border-slate-900/10 text-text-100 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                                @error('fecha') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                            </div>
                            <div x-show="tipo === 'contado'" x-cloak>
                                <label class="block text-xs font-medium uppercase tracking-wider text-text-200 mb-1">Medio de pago</label>
                                <select name="metodo_pago"
                                        class="w-full rounded-xl bg-bg-100 border-slate-900/10 text-text-100 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                                    <option value="efectivo">Efectivo</option>
                                    <option value="transferencia">Transferencia</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                        </div>

                        <!-- Cliente y cupo (solo fiado) -->
                        <div x-show="tipo === 'fiado'" x-cloak class="space-y-3">
                            <label class="block text-xs font-medium uppercase tracking-wider text-text-200">Cliente que fía</label>
                            <select name="cliente_id" x-model="clienteId"
                                    class="w-full rounded-xl bg-bg-100 border-slate-900/10 text-text-100 py-2.5 focus:border-sol-200 focus:ring-sol-200">
                                <option value="">Selecciona un cliente…</option>
                                <template x-for="c in clientes" :key="c.id">
                                    <option :value="String(c.id)" x-text="c.nombre + ' · ' + c.identificacion"></option>
                                </template>
                            </select>

                            <div x-show="cliente" x-cloak class="rounded-2xl bg-bg-100 p-4 space-y-3 ring-1 ring-slate-900/5">
                                <div class="grid grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <p class="text-xs text-text-200">Saldo actual</p>
                                        <p class="cifra font-semibold text-sol-200" x-text="money(cliente?.saldo ?? 0)"></p>
                                    </div>
                                    <div class="text-end">
                                        <p class="text-xs text-text-200">Cupo disponible</p>
                                        <p class="cifra font-semibold text-primary-300" x-text="money(disponible)"></p>
                                    </div>
                                </div>
                                <div class="barra-cupo">
                                    <span :class="usoProyectado >= 90 ? 'critico' : (usoProyectado >= 60 ? 'alto' : '')"
                                          :style="'width: ' + usoProyectado + '%'"></span>
                                </div>
                                <p class="text-[11px] text-text-200" x-show="!excede">
                                    Uso del cupo tras esta venta: <span x-text="Math.round(usoProyectado) + '%'"></span>
                                </p>
                                <p class="text-xs text-rose-700 font-medium" x-show="excede" x-cloak>
                                    Esta venta supera el cupo disponible.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Productos del ticket -->
                    <ul class="px-5 divide-y divide-slate-900/5 max-h-[38vh] overflow-y-auto">
                        <template x-for="(item, i) in carrito" :key="item.id">
                            <li class="py-3 flex items-center gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-text-100 truncate" x-text="item.nombre"></p>
                                    <p class="text-xs text-text-200" x-text="money(item.precio) + ' c/u'"></p>
                                </div>

                                <div class="flex items-center rounded-lg bg-bg-100 ring-1 ring-slate-900/10">
                                    <button type="button" @click="cambiar(item, -1)" class="w-7 h-7 text-text-200 hover:text-text-100" aria-label="Quitar uno">−</button>
                                    <span class="w-8 text-center text-sm font-semibold" x-text="item.cantidad"></span>
                                    <button type="button" @click="cambiar(item, 1)" :disabled="item.cantidad >= item.stock"
                                            class="w-7 h-7 text-text-200 hover:text-text-100 disabled:opacity-30" aria-label="Agregar uno">+</button>
                                </div>

                                <span class="cifra w-24 text-end text-sm font-semibold" x-text="money(item.cantidad * item.precio)"></span>
                                <button type="button" @click="quitar(item)" class="text-text-200 hover:text-rose-700" aria-label="Quitar producto">
                                    <x-icon name="ban" class="w-4 h-4" />
                                </button>

                                <input type="hidden" :name="`items[${i}][producto_id]`" :value="item.id">
                                <input type="hidden" :name="`items[${i}][cantidad]`" :value="item.cantidad">
                            </li>
                        </template>

                        <li x-show="carrito.length === 0" class="py-12 text-center text-sm text-text-200">
                            Toca un producto para agregarlo al ticket.
                        </li>
                    </ul>

                    <!-- Total y confirmación -->
                    <div class="p-5 border-t border-slate-900/5 space-y-3">
                        <div class="flex items-end justify-between">
                            <span class="text-sm text-text-200">Total a pagar</span>
                            <span class="cifra text-3xl font-extrabold text-text-100" x-text="money(total)"></span>
                        </div>

                        @error('items') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
                        @error('cliente_id') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror

                        <p x-show="motivoBloqueo" x-cloak class="text-xs text-sol-200 text-center" x-text="motivoBloqueo"></p>

                        <button type="submit" :disabled="!puedeConfirmar"
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl py-3.5 font-semibold text-sm transition disabled:opacity-40 disabled:cursor-not-allowed"
                                :class="tipo === 'fiado' ? 'bg-sol-100 text-slate-900 hover:bg-sol-200 shadow-lg shadow-amber-500/25' : 'bg-primary-100 text-white hover:bg-primary-200 shadow-lg shadow-primary-100/30'">
                            <x-icon name="check" class="w-4 h-4" />
                            <span x-text="tipo === 'fiado' ? 'Confirmar venta fiada' : 'Confirmar venta de contado'"></span>
                        </button>

                        <button type="button" x-show="carrito.length > 0" @click="vaciar()"
                                class="w-full text-xs text-text-200 hover:text-rose-700">Vaciar ticket</button>
                    </div>
                </form>
            </aside>
        </div>
    </div>
</x-app-layout>
