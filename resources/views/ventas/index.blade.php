<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            {{ __('Historial de ventas') }}
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <form method="GET" action="{{ route('ventas.index') }}" class="flex flex-col sm:flex-row flex-wrap gap-2">
                <select name="tipo" class="rounded-xl bg-bg-200 border-slate-900/10 text-text-100 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                    <option value="">Todos los pagos</option>
                    <option value="contado" @selected(request('tipo') === 'contado')>Contado</option>
                    <option value="fiado" @selected(request('tipo') === 'fiado')>Fiado</option>
                </select>
                <input type="date" name="desde" value="{{ request('desde') }}" aria-label="Desde"
                       class="rounded-xl bg-bg-200 border-slate-900/10 text-text-100 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                <input type="date" name="hasta" value="{{ request('hasta') }}" aria-label="Hasta"
                       class="rounded-xl bg-bg-200 border-slate-900/10 text-text-100 py-2.5 focus:border-primary-300 focus:ring-primary-300">
                <x-button-primary type="submit">Filtrar</x-button-primary>
                @if (request()->hasAny(['tipo', 'desde', 'hasta']))
                    <a href="{{ route('ventas.index') }}" class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-slate-900/5 ring-1 ring-slate-900/10 text-xs font-semibold uppercase tracking-widest text-text-100 hover:bg-slate-900/10">Limpiar</a>
                @endif
            </form>

            <a href="{{ route('ventas.create') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary-100 hover:bg-primary-200 text-sm font-semibold shadow-lg shadow-primary-100/25 transition text-white">
                <x-icon name="plus" class="w-4 h-4" /> Nueva venta
            </a>
        </div>

        <div class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-bg-100/50">
                        <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                            <th class="py-3 px-5 font-medium">Venta</th>
                            <th class="py-3 pe-4 font-medium">Fecha</th>
                            <th class="py-3 pe-4 font-medium">Cliente</th>
                            <th class="py-3 pe-4 font-medium">Pago</th>
                            <th class="py-3 pe-4 font-medium">Estado</th>
                            <th class="py-3 pe-4 font-medium">Registró</th>
                            <th class="py-3 px-5 font-medium text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-900/5">
                        @forelse ($ventas as $venta)
                            <tr class="hover:bg-slate-900/[0.03] transition">
                                <td class="py-3 px-5">
                                    <a href="{{ route('ventas.show', $venta) }}" class="font-semibold hover:text-primary-300">#{{ $venta->id }}</a>
                                </td>
                                <td class="py-3 pe-4 text-text-200">{{ $venta->fecha->format('d/m/Y') }}</td>
                                <td class="py-3 pe-4 text-text-100">{{ $venta->cliente->nombre ?? 'Mostrador' }}</td>
                                <td class="py-3 pe-4">
                                    @if ($venta->esFiada())
                                        <x-badge variant="warning">Fiado</x-badge>
                                    @else
                                        <x-badge variant="success">Contado</x-badge>
                                    @endif
                                </td>
                                <td class="py-3 pe-4">
                                    @switch ($venta->estado)
                                        @case('pagada') <x-badge variant="success">Pagada</x-badge> @break
                                        @case('anulada') <x-badge variant="danger">Anulada</x-badge> @break
                                        @case('parcial') <x-badge variant="info">Abonada</x-badge> @break
                                        @default <x-badge variant="warning">Pendiente</x-badge>
                                    @endswitch
                                </td>
                                <td class="py-3 pe-4 text-text-200">{{ $venta->user->name ?? '—' }}</td>
                                <td class="py-3 px-5 text-end cifra font-semibold text-text-100">${{ number_format($venta->total, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-text-200">No hay ventas con estos filtros.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $ventas->links() }}</div>
    </div>
</x-app-layout>
