<x-app-layout>
    <x-slot name="header">
        {{ __('Usuarios y roles') }}
    </x-slot>

    <div class="max-w-6xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-sm text-text-200 max-w-2xl">
                Administradores y empleados que usan el sistema. Solo el administrador gestiona estas cuentas.
                Las cuentas de cliente se crean desde la ficha de cada cliente.
            </p>
            <a href="{{ route('usuarios.create') }}"
               class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-primary-100 hover:bg-primary-200 text-sm font-semibold shadow-lg shadow-primary-100/25 transition text-white">
                <x-icon name="plus" class="w-4 h-4" /> Nuevo usuario
            </a>
        </div>

        <div class="bg-bg-200 border border-slate-900/5 rounded-2xl shadow-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-bg-100/50">
                        <tr class="text-left text-text-200 text-xs uppercase tracking-wider">
                            <th class="py-3 px-5 font-medium">Nombre</th>
                            <th class="py-3 pe-4 font-medium">Correo</th>
                            <th class="py-3 pe-4 font-medium">Identificación</th>
                            <th class="py-3 pe-4 font-medium">Rol</th>
                            <th class="py-3 pe-4 font-medium">Estado</th>
                            <th class="py-3 px-5 font-medium text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-900/5">
                        @forelse ($usuarios as $usuario)
                            <tr class="hover:bg-slate-900/[0.03]">
                                <td class="py-3 px-5 text-text-100 font-medium">
                                    {{ $usuario->name }}
                                    @if ($usuario->id === auth()->id())
                                        <span class="text-xs text-text-200 font-normal">(tú)</span>
                                    @endif
                                </td>
                                <td class="py-3 pe-4 text-text-200">{{ $usuario->email }}</td>
                                <td class="py-3 pe-4 text-text-200">{{ $usuario->identificacion ?? '—' }}</td>
                                <td class="py-3 pe-4">
                                    @if ($usuario->isAdmin())
                                        <x-badge variant="info">Administrador</x-badge>
                                    @else
                                        <x-badge>Empleado</x-badge>
                                    @endif
                                </td>
                                <td class="py-3 pe-4">
                                    @if ($usuario->activo)
                                        <x-badge variant="success">Activo</x-badge>
                                    @else
                                        <x-badge variant="danger">Desactivado</x-badge>
                                    @endif
                                </td>
                                <td class="py-3 px-5 text-end whitespace-nowrap">
                                    <a href="{{ route('usuarios.edit', $usuario) }}" class="text-accent-200 hover:text-text-100 font-medium">Editar</a>
                                    @if ($usuario->id !== auth()->id())
                                        <form method="POST" action="{{ route('usuarios.toggleActivo', $usuario) }}" class="inline ms-3">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="{{ $usuario->activo ? 'text-rose-700 hover:text-rose-700' : 'text-primary-300 hover:text-text-100' }} font-medium">
                                                {{ $usuario->activo ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-text-200">No hay usuarios registrados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>{{ $usuarios->links() }}</div>
    </div>
</x-app-layout>
