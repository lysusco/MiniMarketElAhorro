{{-- Parcial compartido por crear y editar. Recibe: $cliente (opcional), $puedeEditarCupo (bool). --}}
@php
    $cliente = $cliente ?? null;
    $puedeEditarCupo = $puedeEditarCupo ?? false;
    $valor = fn (string $campo) => old($campo, $cliente?->{$campo});
@endphp

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="md:col-span-2">
        <x-input-label for="nombre" :value="__('Nombre completo')" />
        <x-input id="nombre" name="nombre" type="text" class="mt-1 block w-full" :value="$valor('nombre')" required autofocus />
        <x-input-error :messages="$errors->get('nombre')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="identificacion" :value="__('Identificación (cédula o NIT)')" />
        <x-input id="identificacion" name="identificacion" type="text" class="mt-1 block w-full" :value="$valor('identificacion')" required />
        <x-input-error :messages="$errors->get('identificacion')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="telefono" :value="__('Teléfono')" />
        <x-input id="telefono" name="telefono" type="text" class="mt-1 block w-full" :value="$valor('telefono')" />
        <x-input-error :messages="$errors->get('telefono')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="correo" :value="__('Correo (opcional)')" />
        <x-input id="correo" name="correo" type="email" class="mt-1 block w-full" :value="$valor('correo')" />
        <x-input-error :messages="$errors->get('correo')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="direccion" :value="__('Dirección')" />
        <x-input id="direccion" name="direccion" type="text" class="mt-1 block w-full" :value="$valor('direccion')" />
        <x-input-error :messages="$errors->get('direccion')" class="mt-2" />
    </div>

    @if ($puedeEditarCupo)
        <div class="md:col-span-2 rounded-2xl bg-sol-100/10 ring-1 ring-sol-200/20 p-5">
            <x-input-label for="limite_credito" :value="__('Límite de crédito (cupo máximo para fiar)')" />
            <div class="mt-1 flex items-center gap-2">
                <span class="text-text-200">$</span>
                <x-input id="limite_credito" name="limite_credito" type="number" min="0" step="1000" class="block w-full"
                         :value="$valor('limite_credito')" required />
            </div>
            <p class="mt-2 text-xs text-text-200">Solo el administrador puede definir o cambiar el cupo. No puede ser menor al saldo que el cliente ya debe.</p>
            <x-input-error :messages="$errors->get('limite_credito')" class="mt-2" />
        </div>
    @else
        <div class="md:col-span-2 rounded-2xl bg-slate-900/5 ring-1 ring-slate-900/10 p-4 text-sm text-text-200">
            El cupo de crédito quedará en <span class="font-semibold text-text-100">$0</span>. El administrador lo definirá desde la ficha del cliente.
        </div>
    @endif
</div>
