<x-app-layout>
    <x-slot name="header">
        {{ __('Fiado y cartera') }}
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Resumen -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat label="Clientes registrados" :value="$resumen['clientes']" icon="users" tono="sky" />
            <x-stat label="Con saldo pendiente" :value="$resumen['con_saldo']" icon="wallet" tono="sol" />
            <x-stat label="Cartera total" :value="'$ '.number_format($resumen['cartera'], 0, ',', '.')" icon="money" tono="emerald" />
        </section>

        <!-- Acciones y filtros -->
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
            <form method="GET" action="{{ route('clientes.index') }}" class="flex flex-col sm:flex-row flex-wrap gap-2 flex-1">
                <div class="relative flex-1 min-w-[16rem]">
                    <x-icon name="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-text-200 pointer-events-none" />
                    <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar por nombre o identificación…"
                           class="w-full rounded-xl bg-bg-200 border-slate-900/10 text-text-100 placeholder:text-text-200/60 pl-10 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                </div>
                <label class="inline-flex items-center gap-2 px-3 rounded-xl bg-bg-200 border border-slate-900/10 text-sm text-text-200">
                    <input type="checkbox" name="con_saldo" value="1" @checked(request()->boolean('con_saldo'))
                           class="rounded border-slate-900/20 bg-bg-100 text-sol-100 focus:ring-sol-200">
                    Solo con saldo
                </label>
                <x-button-primary type="submit">Filtrar</x-button-primary>
            </form>

            <div class="flex gap-2">
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('reportes.descargar', ['tipo' => 'cartera', 'formato' => 'pdf']) }}"
                       class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900/5 ring-1 ring-slate-900/10 text-sm font-semibold hover:bg-slate-900/10 transition">
                        <x-icon name="download" class="w-4 h-4" /> Cartera PDF
                    </a>
                @endif
                <a href="{{ route('clientes.create') }}"
                   class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary-100 hover:bg-primary-200 text-sm font-semibold shadow-lg shadow-primary-100/25 transition text-white">
                    <x-icon name="plus" class="w-4 h-4" /> Nuevo cliente
                </a>
            </div>
        </div>

        <!-- Tarjetas de clientes -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse ($clientes as $cliente)
                @php
                    $uso = $cliente->limite_credito > 0 ? min(100, ($cliente->saldo / $cliente->limite_credito) * 100) : 0;
                    $claseBarra = $uso >= 90 ? 'critico' : ($uso >= 60 ? 'alto' : '');
                    $iniciales = collect(explode(' ', $cliente->nombre))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                @endphp
                <a href="{{ route('clientes.show', $cliente) }}"
                   class="group bg-bg-200 border border-slate-900/5 rounded-2xl p-5 shadow-card hover:border-primary-300/30 hover:-translate-y-0.5 transition">
                    <div class="flex items-start gap-4">
                        <span class="shrink-0 grid place-items-center w-12 h-12 rounded-2xl bg-gradient-to-br from-primary-200/80 to-accent-100 text-sm font-bold text-white">{{ $iniciales }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <p class="font-semibold text-text-100 truncate group-hover:text-primary-300">{{ $cliente->nombre }}</p>
                                @unless ($cliente->activo)
                                    <x-badge>Inactivo</x-badge>
                                @endunless
                            </div>
                            <p class="text-xs text-text-200 truncate">{{ $cliente->identificacion }} @if ($cliente->telefono) · {{ $cliente->telefono }} @endif</p>
                        </div>
                    </div>

                    <div class="mt-5 flex items-end justify-between gap-3">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-text-200">Debe</p>
                            <p class="cifra text-xl font-bold {{ $cliente->saldo > 0 ? 'text-sol-200' : 'text-text-200' }}">${{ number_format($cliente->saldo, 0, ',', '.') }}</p>
                        </div>
                        <div class="text-end">
                            <p class="text-[11px] uppercase tracking-wider text-text-200">Cupo disponible</p>
                            <p class="cifra text-sm font-semibold text-primary-300">${{ number_format(max(0, $cliente->creditoDisponible()), 0, ',', '.') }}</p>
                        </div>
                    </div>
                    <div class="barra-cupo mt-4"><span class="{{ $claseBarra }}" style="width: {{ $uso }}%"></span></div>
                </a>
            @empty
                <div class="md:col-span-2 xl:col-span-3 bg-bg-200 border border-dashed border-slate-900/10 rounded-2xl py-16 text-center">
                    <p class="text-text-100 font-medium">Todavía no hay clientes que coincidan.</p>
                    <p class="text-sm text-text-200 mt-1">Registra a quienes compran fiado para llevar el control de sus deudas.</p>
                    <a href="{{ route('clientes.create') }}" class="inline-flex items-center gap-2 mt-5 text-primary-300 font-semibold hover:text-text-100">
                        <x-icon name="plus" class="w-4 h-4" /> Registrar cliente
                    </a>
                </div>
            @endforelse
        </div>

        <div>{{ $clientes->links() }}</div>
    </div>
</x-app-layout>
