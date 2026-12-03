<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('clientes.index') }}" class="text-text-200 hover:text-text-100" aria-label="Volver">
                <x-icon name="arrow" class="w-5 h-5 rotate-180" />
            </a>
            {{ __('Nuevo cliente') }}
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <form method="POST" action="{{ route('clientes.store') }}"
              class="bg-bg-200 border border-slate-900/5 rounded-3xl shadow-card p-6 sm:p-8 space-y-6">
            @csrf
            <div>
                <h2 class="font-display text-xl font-bold">Datos del cliente</h2>
                <p class="text-sm text-text-200 mt-1">Quien compre fiado debe estar registrado con su identificación.</p>
            </div>

            @include('clientes._form', ['cliente' => null, 'puedeEditarCupo' => auth()->user()->isAdmin()])

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-900/5">
                <a href="{{ route('clientes.index') }}" class="px-4 py-2 text-sm text-text-200 hover:text-text-100">Cancelar</a>
                <x-button-primary class="py-3 px-6 normal-case tracking-normal text-sm">Guardar cliente</x-button-primary>
            </div>
        </form>
    </div>
</x-app-layout>
