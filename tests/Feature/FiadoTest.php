<?php

namespace Tests\Feature;

use App\Models\Abono;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiadoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);
    }

    private function empleado(): User
    {
        return User::factory()->create(['role' => User::ROLE_EMPLEADO, 'activo' => true]);
    }

    private function producto(int $stock = 10, float $precio = 1000): Producto
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'General'], ['activo' => true]);

        return Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Producto '.fake()->unique()->word(),
            'codigo' => 'PRD-'.fake()->unique()->numerify('####'),
            'precio_compra' => $precio / 2,
            'precio_venta' => $precio,
            'stock_actual' => $stock,
            'stock_minimo' => 2,
            'activo' => true,
        ]);
    }

    private function cliente(float $limite = 50000, float $saldo = 0, bool $activo = true): Cliente
    {
        return Cliente::create([
            'nombre' => 'Cliente '.fake()->unique()->firstName(),
            'identificacion' => fake()->unique()->numerify('##########'),
            'limite_credito' => $limite,
            'saldo' => $saldo,
            'activo' => $activo,
        ]);
    }

    public function test_venta_de_contado_descuenta_stock_y_registra_movimiento(): void
    {
        $producto = $this->producto(stock: 10, precio: 1500);

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 3]],
        ])->assertRedirect();

        $venta = Venta::firstOrFail();

        $this->assertSame('contado', $venta->tipo_venta);
        $this->assertSame('pagada', $venta->estado);
        $this->assertEquals(4500, (float) $venta->total);
        $this->assertSame(7, $producto->fresh()->stock_actual);
        $this->assertDatabaseHas('movimientos_inventario', [
            'producto_id' => $producto->id,
            'venta_id' => $venta->id,
            'tipo' => MovimientoInventario::TIPO_SALIDA,
            'cantidad' => 3,
        ]);
    }

    public function test_venta_fiada_aumenta_el_saldo_del_cliente(): void
    {
        $cliente = $this->cliente(limite: 50000);
        $producto = $this->producto(stock: 10, precio: 4000);

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'fiado',
            'cliente_id' => $cliente->id,
            'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
        ])->assertRedirect();

        $venta = Venta::firstOrFail();

        $this->assertSame('fiado', $venta->tipo_venta);
        $this->assertSame('pendiente', $venta->estado);
        $this->assertSame($cliente->id, $venta->cliente_id);
        $this->assertEquals(8000, (float) $cliente->fresh()->saldo);
    }

    public function test_venta_fiada_se_rechaza_si_supera_el_cupo_sin_tocar_el_stock(): void
    {
        $cliente = $this->cliente(limite: 10000, saldo: 8000);
        $producto = $this->producto(stock: 10, precio: 5000);

        $response = $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'fiado',
            'cliente_id' => $cliente->id,
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ]);

        $response->assertSessionHasErrors('cliente_id');
        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(10, $producto->fresh()->stock_actual);
        $this->assertEquals(8000, (float) $cliente->fresh()->saldo);
    }

    public function test_venta_se_rechaza_si_no_hay_stock_suficiente_y_no_guarda_nada(): void
    {
        $sinStock = $this->producto(stock: 2);
        $conStock = $this->producto(stock: 10);

        $response = $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [
                ['producto_id' => $conStock->id, 'cantidad' => 1],
                ['producto_id' => $sinStock->id, 'cantidad' => 5],
            ],
        ]);

        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('detalle_ventas', 0);
        $this->assertSame(10, $conStock->fresh()->stock_actual, 'La parte válida de la venta no debe descontarse.');
        $this->assertSame(2, $sinStock->fresh()->stock_actual);
    }

    public function test_no_se_puede_fiar_a_un_cliente_inactivo(): void
    {
        $cliente = $this->cliente(limite: 50000, activo: false);
        $producto = $this->producto();

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'fiado',
            'cliente_id' => $cliente->id,
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ])->assertSessionHasErrors('cliente_id');

        $this->assertDatabaseCount('ventas', 0);
    }

    public function test_una_venta_fiada_exige_cliente(): void
    {
        $producto = $this->producto();

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'fiado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ])->assertSessionHasErrors('cliente_id');
    }

    public function test_abono_disminuye_saldo_y_pasa_la_venta_a_parcial(): void
    {
        $cliente = $this->cliente(limite: 50000, saldo: 10000);
        $venta = Venta::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->empleado()->id,
            'fecha' => now()->toDateString(),
            'tipo_venta' => 'fiado',
            'subtotal' => 10000,
            'total' => 10000,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->empleado())->post(route('ventas.abonos.store', $venta), [
            'monto' => 4000,
            'metodo_pago' => 'efectivo',
        ])->assertRedirect(route('ventas.show', $venta));

        $this->assertEquals(6000, (float) $cliente->fresh()->saldo);
        $this->assertSame('parcial', $venta->fresh()->estado);
        $this->assertEquals(6000, $venta->fresh()->saldoPendiente());
    }

    public function test_abono_completo_marca_la_venta_como_pagada(): void
    {
        $cliente = $this->cliente(limite: 50000, saldo: 3000);
        $venta = Venta::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->empleado()->id,
            'fecha' => now()->toDateString(),
            'tipo_venta' => 'fiado',
            'subtotal' => 3000,
            'total' => 3000,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->admin())->post(route('ventas.abonos.store', $venta), [
            'monto' => 3000,
            'metodo_pago' => 'transferencia',
        ]);

        $this->assertSame('pagada', $venta->fresh()->estado);
        $this->assertEquals(0, (float) $cliente->fresh()->saldo);
        $this->assertDatabaseHas('abonos', ['venta_id' => $venta->id, 'metodo_pago' => 'transferencia']);
    }

    public function test_abono_no_puede_superar_el_saldo_pendiente(): void
    {
        $cliente = $this->cliente(limite: 50000, saldo: 3000);
        $venta = Venta::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->empleado()->id,
            'fecha' => now()->toDateString(),
            'tipo_venta' => 'fiado',
            'subtotal' => 3000,
            'total' => 3000,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($this->empleado())->post(route('ventas.abonos.store', $venta), [
            'monto' => 3500,
            'metodo_pago' => 'efectivo',
        ])->assertSessionHasErrors('monto');

        $this->assertDatabaseCount('abonos', 0);
        $this->assertEquals(3000, (float) $cliente->fresh()->saldo);
    }

    public function test_no_se_registran_abonos_en_ventas_de_contado(): void
    {
        $venta = Venta::create([
            'cliente_id' => null,
            'user_id' => $this->empleado()->id,
            'fecha' => now()->toDateString(),
            'tipo_venta' => 'contado',
            'subtotal' => 1000,
            'total' => 1000,
            'estado' => 'pagada',
        ]);

        $this->actingAs($this->empleado())->post(route('ventas.abonos.store', $venta), [
            'monto' => 500,
            'metodo_pago' => 'efectivo',
        ])->assertRedirect(route('ventas.show', $venta))->assertSessionHas('error');

        $this->assertDatabaseCount('abonos', 0);
    }

    public function test_empleado_crea_cliente_con_cupo_cero(): void
    {
        $this->actingAs($this->empleado())->post(route('clientes.store'), [
            'nombre' => 'Doña Rosa',
            'identificacion' => '123456',
            'limite_credito' => 900000,
        ])->assertRedirect();

        $this->assertDatabaseHas('clientes', ['identificacion' => '123456', 'limite_credito' => 0]);
    }

    public function test_admin_crea_cliente_con_cupo_definido(): void
    {
        $this->actingAs($this->admin())->post(route('clientes.store'), [
            'nombre' => 'Don Pedro',
            'identificacion' => '987654',
            'limite_credito' => 250000,
        ]);

        $this->assertDatabaseHas('clientes', ['identificacion' => '987654', 'limite_credito' => 250000]);
    }

    public function test_empleado_no_puede_editar_el_cupo_de_un_cliente(): void
    {
        $cliente = $this->cliente(limite: 50000);

        $this->actingAs($this->empleado())->get(route('clientes.edit', $cliente))->assertForbidden();
        $this->actingAs($this->empleado())->put(route('clientes.update', $cliente), [
            'nombre' => $cliente->nombre,
            'identificacion' => $cliente->identificacion,
            'limite_credito' => 999999,
        ])->assertForbidden();

        $this->assertEquals(50000, (float) $cliente->fresh()->limite_credito);
    }

    public function test_el_limite_no_puede_quedar_por_debajo_del_saldo_actual(): void
    {
        $cliente = $this->cliente(limite: 50000, saldo: 30000);

        $this->actingAs($this->admin())->put(route('clientes.update', $cliente), [
            'nombre' => $cliente->nombre,
            'identificacion' => $cliente->identificacion,
            'limite_credito' => 20000,
        ])->assertSessionHasErrors('limite_credito');

        $this->assertEquals(50000, (float) $cliente->fresh()->limite_credito);
    }

    public function test_la_identificacion_de_cliente_debe_ser_unica(): void
    {
        $this->cliente();
        $existente = Cliente::firstOrFail();

        $this->actingAs($this->admin())->post(route('clientes.store'), [
            'nombre' => 'Repetido',
            'identificacion' => $existente->identificacion,
        ])->assertSessionHasErrors('identificacion');
    }

    public function test_desactivar_un_cliente_conserva_su_saldo(): void
    {
        $cliente = $this->cliente(limite: 50000, saldo: 7000, activo: true);

        $this->actingAs($this->admin())->patch(route('clientes.toggleActivo', $cliente))->assertRedirect();

        $this->assertFalse($cliente->fresh()->activo);
        $this->assertEquals(7000, (float) $cliente->fresh()->saldo);
    }

    public function test_las_pantallas_de_fiado_y_ventas_se_renderizan_con_datos(): void
    {
        $admin = $this->admin();
        $empleado = $this->empleado();
        $cliente = $this->cliente(limite: 50000);
        $producto = $this->producto(stock: 10, precio: 2500);

        // Una venta fiada con un abono parcial, para que todas las pantallas tengan datos reales.
        $this->actingAs($empleado)->post(route('ventas.store'), [
            'tipo_venta' => 'fiado',
            'cliente_id' => $cliente->id,
            'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
        ]);
        $venta = Venta::firstOrFail();
        $this->actingAs($empleado)->post(route('ventas.abonos.store', $venta), [
            'monto' => 1000,
            'metodo_pago' => 'efectivo',
        ]);

        $this->actingAs($empleado);
        $this->get(route('clientes.index'))->assertOk()->assertSee($cliente->nombre);
        $this->get(route('clientes.create'))->assertOk();
        $this->get(route('clientes.show', $cliente))->assertOk()->assertSee('Vender fiado');
        $this->get(route('ventas.index'))->assertOk()->assertSee('#'.$venta->id);
        $this->get(route('ventas.create', ['cliente' => $cliente->id]))->assertOk()->assertSee('Confirmar venta fiada');
        $this->get(route('ventas.show', $venta))->assertOk()->assertSee('Registrar abono');

        $this->actingAs($admin);
        $this->get(route('clientes.edit', $cliente))->assertOk()->assertSee('Límite de crédito');
        $this->get(route('clientes.show', $cliente))->assertOk()->assertSee('Editar y cupo');
        $this->get(route('dashboard'))->assertOk()->assertSee('Quién debe más');
    }

    public function test_el_historial_de_abonos_muestra_quien_registro_el_abono(): void
    {
        $empleado = $this->empleado();
        $cliente = $this->cliente(limite: 50000, saldo: 2000);
        $venta = Venta::create([
            'cliente_id' => $cliente->id,
            'user_id' => $empleado->id,
            'fecha' => now()->toDateString(),
            'tipo_venta' => 'fiado',
            'subtotal' => 2000,
            'total' => 2000,
            'estado' => 'pendiente',
        ]);

        $this->actingAs($empleado)->post(route('ventas.abonos.store', $venta), [
            'monto' => 500,
            'metodo_pago' => 'efectivo',
            'observacion' => 'Pagó la mitad',
        ]);

        $abono = Abono::firstOrFail();
        $this->assertSame($empleado->id, $abono->user_id);
        $this->assertSame('Pagó la mitad', $abono->observacion);
    }
}
