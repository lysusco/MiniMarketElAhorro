<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('clientes.index') }}" class="text-text-200 hover:text-text-100 shrink-0" aria-label="Volver a clientes">
                <x-icon name="arrow" class="w-5 h-5 rotate-180" />
            </a>
            <span class="truncate">{{ $cliente->nombre }}</span>
        </div>
    </x-slot>

    @php
        $uso = $cliente->limite_credito > 0 ? min(100, ($cliente->saldo / $cliente->limite_credito) * 100) : 0;
        $claseBarra = $uso >= 90 ? 'critico' : ($uso >= 60 ? 'alto' : '');
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Estado de cuenta -->
        <section class="relative overflow-hidden rounded-3xl border border-slate-900/5 bg-gradient-to-br from-sol-100/20 via-bg-200 to-primary-100/15 p-6 sm:p-8 shadow-card">
            <div class="absolute -right-20 -top-20 w-72 h-72 rounded-full bg-sol-100/10 blur-3xl pointer-events-none"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-3 gap-6 items-center">
                <div class="lg:col-span-1">
                    <p class="text-sm text-text-200">Saldo pendiente</p>
                    <p class="cifra text-5xl font-extrabold mt-1 {{ $cliente->saldo > 0 ? 'text-sol-200' : 'text-primary-300' }}">
                        ${{ number_format($cliente->saldo, 0, ',', '.') }}
                    </p>
                    <p class="mt-2 text-sm text-text-200">
                        @if ($cliente->saldo > 0)
                            Puede abonar en cualquiera de sus ventas fiadas.
                        @else
                            Está al día: no debe nada.
                        @endif
                    </p>
                </div>

                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-slate-900/5 p-4">
                        <p class="text-xs text-text-200">Límite de crédito</p>
                        <p class="cifra text-lg font-semibold mt-1">${{ number_format($cliente->limite_credito, 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-slate-900/5 p-4">
                        <p class="text-xs text-text-200">Cupo disponible</p>
                        <p class="cifra text-lg font-semibold text-primary-300 mt-1">${{ number_format(max(0, $cliente->creditoDisponible()), 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-2xl bg-bg-100/60 ring-1 ring-slate-900/5 p-4">
                        <p class="text-xs text-text-200">Estado</p>
                        <p class="mt-1">
                            @if ($cliente->activo)
                                <x-badge variant="success">Puede fiar</x-badge>
                            @else
                                <x-badge variant="danger">Inactivo</x-badge>
                            @endif
                        </p>
                    </div>
                    <div class="sm:col-span-3">
                        <div class="flex justify-between text-xs text-text-200 mb-2">
                            <span>Uso del cupo</span><span>{{ round($uso) }}%</span>
                        </div>
                        <div class="barra-cupo"><span class="{{ $claseBarra }}" style="width: {{ $uso }}%"></span></div>
                    </div>
                </div>
            </div>

            <div class="relative mt-6 flex flex-wrap gap-3">
                @if ($cliente->activo)
                    <a href="{{ route('ventas.create', ['cliente' => $cliente->id]) }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-sol-100 text-slate-900 hover:bg-sol-200 font-semibold text-sm shadow-lg shadow-amber-500/25 transition">
                        <x-icon name="cart" class="w-4 h-4" /> Vender fiado
                    </a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('clientes.edit', $cliente) }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900/5 ring-1 ring-slate-900/10 hover:bg-slate-900/10 font-semibold text-sm transition">
                        <x-icon name="edit" class="w-4 h-4" /> Editar y cupo
                    </a>
                    <form method="POST" action="{{ route('clientes.toggleActivo', $cliente) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900/5 ring-1 ring-slate-900/10 hover:bg-slate-900/10 font-semibold text-sm transition">
                            <x-icon name="ban" class="w-4 h-4" /> {{ $cliente->activo ? 'Desactivar' : 'Activar' }}
                        </button>
                    </form>
                @endif
            </div>
        </section>

        <!-- Acceso al portal del cliente (solo administrador) -->
        @if (auth()->user()->isAdmin())
            <section class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card p-5">
                @if ($cliente->user)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-sm">
                        <p class="text-text-200">
                            Acceso al portal: <span class="text-text-100 font-medium">{{ $cliente->user->email }}</span>.
                            Entra con su correo o su identificación.
                        </p>
                        <x-badge variant="success">Con acceso</x-badge>
                    </div>
                @else
                    <form method="POST" action="{{ route('clientes.acceso.store', $cliente) }}"
                          class="grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-3 items-end">
                        @csrf
                        <div>
                            <x-input-label for="acceso_email" :value="__('Correo de acceso')" />
                            <x-input id="acceso_email" name="email" type="email" class="mt-1 block w-full"
                                     :value="old('email', $cliente->correo)" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="acceso_password" :value="__('Contraseña temporal (mín. 8)')" />
                            <x-input id="acceso_password" name="password" type="password" class="mt-1 block w-full"
                                     autocomplete="new-password" required />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>
                        <x-button-primary class="py-2.5 justify-center">Crear acceso</x-button-primary>
                    </form>
                    <p class="mt-3 text-xs text-text-200">
                        Sin acceso, el cliente no puede entrar al portal. Comparte la contraseña temporal en persona.
                    </p>
                @endif
            </section>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Datos -->
            <x-card title="Datos de contacto">
                <dl class="space-y-4 text-sm">
                    <div>
                        <dt class="text-xs text-text-200">Identificación</dt>
                        <dd class="text-text-100 font-medium">{{ $cliente->identificacion }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-200">Teléfono</dt>
                        <dd class="text-text-100">{{ $cliente->telefono ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-200">Correo</dt>
                        <dd class="text-text-100 break-all">{{ $cliente->correo ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-text-200">Dirección</dt>
                        <dd class="text-text-100">{{ $cliente->direccion ?? '—' }}</dd>
                    </div>
                </dl>
            </x-card>

            <!-- Historial de compras fiadas y de contado -->
            <div class="lg:col-span-2">
                <x-card>
                    <x-slot name="header">
                        <div class="flex items-center justify-between">
                            <h3 class="font-display font-semibold text-lg">Movimientos</h3>
                            <span class="text-xs text-text-200">{{ $ventas->total() }} {{ $ventas->total() === 1 ? 'venta' : 'ventas' }}</span>
                        </div>
                    </x-slot>

                    <div class="overflow-x-auto -mx-5">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                                    <th class="py-2 px-5 font-medium">Venta</th>
                                    <th class="py-2 pe-4 font-medium">Fecha</th>
                                    <th class="py-2 pe-4 font-medium">Pago</th>
                                    <th class="py-2 pe-4 font-medium text-end">Total</th>
                                    <th class="py-2 px-5 font-medium text-end">Debe</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-900/5">
                                @forelse ($ventas as $venta)
                                    @php $debe = $venta->esAnulada() ? 0 : max(0, (float) $venta->total - (float) $venta->abonos->sum('monto')); @endphp
                                    <tr class="hover:bg-slate-900/[0.03]">
                                        <td class="py-3 px-5">
                                            <a href="{{ route('ventas.show', $venta) }}" class="font-semibold hover:text-primary-300">#{{ $venta->id }}</a>
                                        </td>
                                        <td class="py-3 pe-4 text-text-200">{{ $venta->fecha->format('d/m/Y') }}</td>
                                        <td class="py-3 pe-4">
                                            @if ($venta->esFiada())
                                                <x-badge variant="warning">Fiado</x-badge>
                                            @else
                                                <x-badge variant="success">Contado</x-badge>
                                            @endif
                                        </td>
                                        <td class="py-3 pe-4 text-end cifra">${{ number_format($venta->total, 0, ',', '.') }}</td>
                                        <td class="py-3 px-5 text-end cifra {{ $debe > 0.005 ? 'text-sol-200 font-semibold' : 'text-text-200' }}">
                                            ${{ number_format($debe, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-text-200">Este cliente aún no tiene compras registradas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $ventas->links() }}</div>
                </x-card>
            </div>
        </div>
    </div>
</x-app-layout>
