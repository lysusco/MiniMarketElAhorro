<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    /** Administrador y empleado pueden consultar y registrar clientes. */
    public function viewAny(User $user): bool
    {
        return ! $user->isCliente();
    }

    public function view(User $user, Cliente $cliente): bool
    {
        return ! $user->isCliente();
    }

    public function create(User $user): bool
    {
        return ! $user->isCliente();
    }

    /** Editar datos y cupo: solo administrador. */
    public function update(User $user, Cliente $cliente): bool
    {
        return $user->isAdmin();
    }

    /** Activar o desactivar cliente: solo administrador. */
    public function toggleActivo(User $user, Cliente $cliente): bool
    {
        return $user->isAdmin();
    }

    /** Dar acceso al portal del cliente: solo administrador. */
    public function crearAcceso(User $user, Cliente $cliente): bool
    {
        return $user->isAdmin();
    }
}
