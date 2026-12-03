<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAccesoClienteRequest;
use App\Http\Requests\StoreClienteRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Models\Cliente;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Cliente::class);

        $clientes = Cliente::query()
            ->when($request->filled('buscar'), function ($q) use ($request) {
                $termino = '%'.$request->buscar.'%';
                $q->where(fn ($sub) => $sub->where('nombre', 'like', $termino)
                    ->orWhere('identificacion', 'like', $termino));
            })
            ->when($request->boolean('con_saldo'), fn ($q) => $q->where('saldo', '>', 0))
            ->orderByDesc('saldo')
            ->orderBy('nombre')
            ->paginate(12)
            ->withQueryString();

        $resumen = [
            'clientes' => Cliente::count(),
            'con_saldo' => Cliente::where('saldo', '>', 0)->count(),
            'cartera' => (float) Cliente::sum('saldo'),
        ];

        return view('clientes.index', compact('clientes', 'resumen'));
    }

    public function create(): View
    {
        $this->authorize('create', Cliente::class);

        return view('clientes.create');
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $this->authorize('create', Cliente::class);

        $datos = $request->validated();

        // Solo el administrador define el cupo; un empleado crea el cliente con cupo 0.
        if (! $request->user()->isAdmin()) {
            $datos['limite_credito'] = 0;
        }

        $cliente = Cliente::create($datos + ['saldo' => 0, 'activo' => true]);

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Cliente registrado correctamente.');
    }

    public function show(Cliente $cliente): View
    {
        $this->authorize('view', $cliente);

        $ventas = $cliente->ventas()
            ->with('abonos')
            ->latest('fecha')
            ->latest('id')
            ->paginate(10);

        return view('clientes.show', compact('cliente', 'ventas'));
    }

    public function edit(Cliente $cliente): View
    {
        $this->authorize('update', $cliente);

        return view('clientes.edit', compact('cliente'));
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $this->authorize('update', $cliente);

        $cliente->update($request->validated());

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Datos del cliente actualizados.');
    }

    public function toggleActivo(Cliente $cliente): RedirectResponse
    {
        $this->authorize('toggleActivo', $cliente);

        $cliente->update(['activo' => ! $cliente->activo]);

        return redirect()->route('clientes.show', $cliente)
            ->with('success', $cliente->activo ? 'Cliente activado.' : 'Cliente desactivado: no podrá comprar fiado.');
    }

    /**
     * Crea la cuenta con la que el cliente entra al portal (rol cliente).
     */
    public function crearAcceso(StoreAccesoClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $this->authorize('crearAcceso', $cliente);

        if ($cliente->user_id) {
            return redirect()->route('clientes.show', $cliente)
                ->with('error', 'Este cliente ya tiene acceso al portal.');
        }

        if (User::where('identificacion', $cliente->identificacion)->exists()) {
            return redirect()->route('clientes.show', $cliente)
                ->with('error', 'Ya existe un usuario con la identificación de este cliente. Revisa la lista de usuarios.');
        }

        $usuario = User::create([
            'name' => $cliente->nombre,
            'email' => $request->validated('email'),
            'identificacion' => $cliente->identificacion,
            'password' => $request->validated('password'),
            'role' => User::ROLE_CLIENTE,
            'activo' => true,
        ]);

        $cliente->update(['user_id' => $usuario->id]);

        return redirect()->route('clientes.show', $cliente)
            ->with('success', 'Acceso creado. El cliente puede entrar con su correo o con su identificación.');
    }
}
