<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Requests\UpdateUsuarioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administración de cuentas del personal (administradores y empleados).
 * Las cuentas de cliente se administran desde la ficha del cliente.
 */
class UsuarioController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        $usuarios = User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_EMPLEADO])
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15);

        return view('usuarios.index', compact('usuarios'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('usuarios.create');
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $usuario = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'identificacion' => $request->validated('identificacion') ?: null,
            'password' => $request->validated('password'),
            'role' => $request->validated('role'),
            'activo' => true,
        ]);

        return redirect()->route('usuarios.index')
            ->with('success', "Usuario {$usuario->name} creado.");
    }

    public function edit(User $usuario): View|RedirectResponse
    {
        $this->authorize('update', $usuario);

        if ($usuario->isCliente()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Las cuentas de cliente se administran desde la ficha del cliente.');
        }

        return view('usuarios.edit', compact('usuario'));
    }

    public function update(UpdateUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $this->authorize('update', $usuario);

        if ($usuario->isCliente()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Las cuentas de cliente se administran desde la ficha del cliente.');
        }

        $nuevoRol = $request->validated('role');

        if ($usuario->id === $request->user()->id && $nuevoRol !== User::ROLE_ADMIN) {
            return back()->withErrors(['role' => 'No puedes quitarte tu propio rol de administrador.'])->withInput();
        }

        if ($usuario->isAdmin() && $nuevoRol !== User::ROLE_ADMIN && $this->esUltimoAdminActivo($usuario)) {
            return back()->withErrors(['role' => 'Debe quedar al menos un administrador activo.'])->withInput();
        }

        $datos = [
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'identificacion' => $request->validated('identificacion') ?: null,
            'role' => $nuevoRol,
        ];

        if ($request->filled('password')) {
            $datos['password'] = $request->validated('password');
        }

        $usuario->update($datos);

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado.');
    }

    public function toggleActivo(Request $request, User $usuario): RedirectResponse
    {
        $this->authorize('toggleActivo', $usuario);

        if ($usuario->isCliente()) {
            return redirect()->route('usuarios.index')
                ->with('error', 'Las cuentas de cliente se administran desde la ficha del cliente.');
        }

        if ($usuario->id === $request->user()->id) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        if ($usuario->activo && $usuario->isAdmin() && $this->esUltimoAdminActivo($usuario)) {
            return back()->with('error', 'Debe quedar al menos un administrador activo.');
        }

        $usuario->update(['activo' => ! $usuario->activo]);

        return redirect()->route('usuarios.index')
            ->with('success', $usuario->activo
                ? 'Usuario activado.'
                : 'Usuario desactivado: ya no podrá iniciar sesión.');
    }

    /**
     * Indica si el usuario es el único administrador activo (no se le puede quitar el acceso).
     */
    private function esUltimoAdminActivo(User $usuario): bool
    {
        return ! User::where('role', User::ROLE_ADMIN)
            ->where('activo', true)
            ->where('id', '!=', $usuario->id)
            ->exists();
    }
}
