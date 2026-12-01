<?php

use App\Http\Controllers\AbonoController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\AjusteController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ClienteAbonosController;
use App\Http\Controllers\ClienteCatalogoController;
use App\Http\Controllers\ClienteDashboardController;
use App\Http\Controllers\ClienteVentasController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MovimientoInventarioController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\VentaController;
use Illuminate\Support\Facades\Route;

// La raíz del sitio redirige según el rol del usuario autenticado.
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('dashboard');
    }

    $user = auth()->user();

    if ($user->isCliente()) {
        return redirect()->route('cliente.panel');
    }

    return redirect()->route('dashboard');
});

Route::middleware('auth')->group(function () {
    // Perfil del usuario (Breeze), disponible para todos los roles.
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'rol:admin,empleado'])->group(function () {
    // Panel principal con indicadores del minimercado.
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Consulta de productos disponible para admin y empleado.
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');

    // Entradas de mercancía (compras): registro y consulta para admin y empleado.
    Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
    Route::get('/compras/create', [CompraController::class, 'create'])->name('compras.create');
    Route::post('/compras', [CompraController::class, 'store'])->name('compras.store');
    Route::get('/compras/{compra}', [CompraController::class, 'show'])->name('compras.show');
    Route::get('/compras/{compra}/edit', [CompraController::class, 'edit'])->name('compras.edit');
    Route::put('/compras/{compra}', [CompraController::class, 'update'])->name('compras.update');
    Route::post('/compras/{compra}/finalizar', [CompraController::class, 'finalizar'])->name('compras.finalizar');
    Route::patch('/compras/{compra}/inactivar', [CompraController::class, 'inactivar'])->name('compras.inactivar');

    // Ajustes de inventario.
    Route::get('/ajustes', [AjusteController::class, 'index'])->name('ajustes.index');
    Route::get('/ajustes/create', [AjusteController::class, 'create'])->name('ajustes.create');
    Route::post('/ajustes', [AjusteController::class, 'store'])->name('ajustes.store');
    Route::get('/ajustes/{ajuste}', [AjusteController::class, 'show'])->name('ajustes.show');
    Route::get('/ajustes/{ajuste}/edit', [AjusteController::class, 'edit'])->name('ajustes.edit');
    Route::put('/ajustes/{ajuste}', [AjusteController::class, 'update'])->name('ajustes.update');
    Route::post('/ajustes/{ajuste}/finalizar', [AjusteController::class, 'finalizar'])->name('ajustes.finalizar');
    Route::patch('/ajustes/{ajuste}/inactivar', [AjusteController::class, 'inactivar'])->name('ajustes.inactivar');

    Route::get('/movimientos', [MovimientoInventarioController::class, 'index'])->name('movimientos.index');

    // Clientes y ventas (fiado): admin y empleado registran; el límite de crédito lo define el admin.
    // Las rutas fijas (create/nueva) van antes de las que reciben un {parámetro}.
    Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
    Route::get('/clientes/create', [ClienteController::class, 'create'])->name('clientes.create');
    Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
    Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->name('clientes.show');

    Route::get('/ventas', [VentaController::class, 'index'])->name('ventas.index');
    Route::get('/ventas/nueva', [VentaController::class, 'create'])->name('ventas.create');
    Route::post('/ventas', [VentaController::class, 'store'])->name('ventas.store');
    Route::get('/ventas/{venta}', [VentaController::class, 'show'])->name('ventas.show');
    Route::post('/ventas/{venta}/abonos', [AbonoController::class, 'store'])->name('ventas.abonos.store');
    Route::get('/ventas/{venta}/recibo', [VentaController::class, 'recibo'])->name('ventas.recibo');

    // Cierre de caja del día: consulta, no guarda nada.
    Route::get('/caja', [CajaController::class, 'index'])->name('caja.index');

    // Gestionar categorías y productos es exclusivo del administrador (matriz de permisos).
    Route::middleware('rol:admin')->group(function () {
        Route::resource('categorias', CategoriaController::class)->except(['show']);
        Route::resource('proveedores', ProveedorController::class)
            ->parameters(['proveedores' => 'proveedor'])
            ->except(['show']);

        Route::get('/productos/create', [ProductoController::class, 'create'])->name('productos.create');
        Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
        Route::get('/productos/{producto}/edit', [ProductoController::class, 'edit'])->name('productos.edit');
        Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
        Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');
        Route::patch('/productos/{producto}/toggle-activo', [ProductoController::class, 'toggleActivo'])->name('productos.toggleActivo');

        // Editar clientes y su límite de crédito: solo administrador.
        Route::get('/clientes/{cliente}/edit', [ClienteController::class, 'edit'])->name('clientes.edit');
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
        Route::patch('/clientes/{cliente}/toggle-activo', [ClienteController::class, 'toggleActivo'])->name('clientes.toggleActivo');
        Route::post('/clientes/{cliente}/acceso', [ClienteController::class, 'crearAcceso'])->name('clientes.acceso.store');

        // Anular una venta revierte stock y saldo; las reglas están en VentaPolicy::anular.
        Route::post('/ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');

        // Usuarios del personal (administradores y empleados).
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/create', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{usuario}/toggle-activo', [UsuarioController::class, 'toggleActivo'])->name('usuarios.toggleActivo');

        // Reportes de cartera e inventario (PDF, Excel y CSV): solo administrador.
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
        Route::get('/reportes/generar', [ReporteController::class, 'generar'])->name('reportes.generar');
        Route::get('/reportes/{tipo}/{formato}', [ReporteController::class, 'descargar'])
            ->whereIn('tipo', ['cartera', 'inventario', 'ventas'])
            ->whereIn('formato', ['pdf', 'xlsx', 'csv'])
            ->name('reportes.descargar');
    });
});

Route::middleware(['auth', 'rol:cliente'])->prefix('cliente')->name('cliente.')->group(function () {
    Route::get('/panel', ClienteDashboardController::class)->name('panel');
    Route::get('/catalogo', [ClienteCatalogoController::class, 'index'])->name('catalogo');
    Route::get('/ventas', [ClienteVentasController::class, 'index'])->name('ventas.index');
    Route::get('/ventas/{venta}', [ClienteVentasController::class, 'show'])->name('ventas.show');
    Route::get('/abonos', [ClienteAbonosController::class, 'index'])->name('abonos.index');
});

require __DIR__.'/auth.php';
