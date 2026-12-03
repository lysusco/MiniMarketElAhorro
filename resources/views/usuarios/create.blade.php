<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('usuarios.index') }}" class="text-text-200 hover:text-text-100" aria-label="Volver">
                <x-icon name="arrow" class="w-5 h-5 rotate-180" />
            </a>
            {{ __('Nuevo usuario') }}
        </div>
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <form method="POST" action="{{ route('usuarios.store') }}"
              class="bg-bg-200 border border-slate-900/5 rounded-3xl shadow-card p-6 sm:p-8 space-y-6">
            @csrf

            <div>
                <h2 class="font-display text-xl font-bold">Datos del usuario</h2>
                <p class="text-sm text-text-200 mt-1">Esta persona entrará con el correo o la identificación y la contraseña temporal que escribas.</p>
            </div>

            @include('usuarios._form', ['usuario' => null])

            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-900/5">
                <a href="{{ route('usuarios.index') }}" class="px-4 py-2 text-sm text-text-200 hover:text-text-100">Cancelar</a>
                <x-button-primary class="py-3 px-6 normal-case tracking-normal text-sm">Crear usuario</x-button-primary>
            </div>
        </form>
    </div>
</x-app-layout>
