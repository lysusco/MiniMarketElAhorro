<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venta;

class VentaPolicy
{
    /**
     * Anular revierte stock y saldos: solo el administrador, y solo si la venta no está anulada.
     */
    public function anular(User $user, Venta $venta): bool
    {
        return $user->isAdmin() && ! $venta->esAnulada();
    }
}
