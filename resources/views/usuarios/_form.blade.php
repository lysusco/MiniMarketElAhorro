{{-- Parcial compartido por crear y editar. Recibe: $usuario (opcional; null al crear). --}}
@php
    $usuario = $usuario ?? null;
    $esNuevo = $usuario === null;
    $valor = fn (string $campo) => old($campo, $usuario?->{$campo});
    $rolActual = old('role', $usuario?->role ?? 'empleado');
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="md:col-span-2">
        <x-input-label for="name" :value="__('Nombre completo')" />
        <x-input id="name" name="name" type="text" class="mt-1 block w-full" :value="$valor('name')" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="email" :value="__('Correo de acceso')" />
        <x-input id="email" name="email" type="email" class="mt-1 block w-full" :value="$valor('email')" required />
        <x-input-error :messages="$errors->get('email')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="identificacion" :value="__('Identificación (opcional)')" />
        <x-input id="identificacion" name="identificacion" type="text" class="mt-1 block w-full" :value="$valor('identificacion')" />
        <x-input-error :messages="$errors->get('identificacion')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="role" :value="__('Rol')" />
        <select id="role" name="role" required
                class="mt-1 block w-full rounded-md bg-bg-100 border-slate-900/10 text-text-100 focus:border-primary-300 focus:ring-primary-300">
            <option value="empleado" @selected($rolActual === 'empleado')>Empleado · vende, registra fiados y abonos</option>
            <option value="admin" @selected($rolActual === 'admin')>Administrador · acceso completo, reportes y usuarios</option>
        </select>
        <x-input-error :messages="$errors->get('role')" class="mt-2" />
    </div>

    <div class="md:col-span-2 rounded-2xl bg-slate-900/5 ring-1 ring-slate-900/10 p-5 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="password" :value="$esNuevo ? __('Contraseña temporal') : __('Nueva contraseña (opcional)')" />
            <x-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="$esNuevo" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="password_confirmation" :value="__('Repetir contraseña')" />
            <x-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="$esNuevo" />
        </div>
        <p class="md:col-span-2 text-xs text-text-200">
            Mínimo 8 caracteres. Compártela en persona: el sistema no envía correos.
        </p>
    </div>
</div>
