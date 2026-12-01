<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('clientes.show', $cliente) }}" class="text-text-200 hover:text-text-100 shrink-0" aria-label="Volver a la ficha">
                <x-icon name="arrow" class="w-5 h-5 rotate-180" />
            </a>
            <span class="truncate">Editar {{ $cliente->nombre }}</span>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <form method="POST" action="{{ route('clientes.update', $cliente) }}"
              class="bg-bg-200 border border-slate-900/5 rounded-3xl shadow-card p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-bg-100/60 ring-1 ring-slate-900/5 p-4 flex items-center justify-between text-sm">
                <span class="text-text-200">Saldo pendiente actual</span>
                <span class="cifra font-semibold text-sol-200">${{ number_format($cliente->saldo, 0, ',', '.') }}</span>
            </div>

            @include('clientes._form', ['cliente' => $cliente, 'puedeEditarCupo' => true])

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-900/5">
                <a href="{{ route('clientes.show', $cliente) }}" class="px-4 py-2 text-sm text-text-200 hover:text-text-100">Cancelar</a>
                <x-button-primary class="py-3 px-6 normal-case tracking-normal text-sm">Guardar cambios</x-button-primary>
            </div>
        </form>
    </div>
</x-app-layout>
