<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('usuarios.index') }}" class="text-text-200 hover:text-text-100 shrink-0" aria-label="Volver a usuarios">
                <x-icon name="arrow" class="w-5 h-5 rotate-180" />
            </a>
            <span class="truncate">Editar {{ $usuario->name }}</span>
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <form method="POST" action="{{ route('usuarios.update', $usuario) }}"
              class="bg-bg-200 border border-slate-900/5 rounded-3xl shadow-card p-6 sm:p-8 space-y-6">
            @csrf
            @method('PUT')

            @include('usuarios._form', ['usuario' => $usuario])

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-900/5">
                <a href="{{ route('usuarios.index') }}" class="px-4 py-2 text-sm text-text-200 hover:text-text-100">Cancelar</a>
                <x-button-primary class="py-3 px-6 normal-case tracking-normal text-sm">Guardar cambios</x-button-primary>
            </div>
        </form>
    </div>
</x-app-layout>
