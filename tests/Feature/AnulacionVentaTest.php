<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnulacionVentaTest extends TestCase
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

    private function cliente(float $limite = 50000): Cliente
    {
        return Cliente::create([
            'nombre' => 'Cliente '.fake()->unique()->firstName(),
            'identificacion' => fake()->unique()->numerify('##########'),
            'limite_credito' => $limite,
            'saldo' => 0,
            'activo' => true,
        ]);
    }

    private function venderContado(Producto $producto, int $cantidad): Venta
    {
        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => $cantidad]],
        ])->assertRedirect();

        return Venta::latest('id')->firstOrFail();
    }

    private function venderFiado(Cliente $cliente, Producto $producto, int $cantidad): Venta
    {
        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'fiado',
            'cliente_id' => $cliente->id,
            'items' => [['producto_id' => $producto->id, 'cantidad' => $cantidad]],
        ])->assertRedirect();

        return Venta::latest('id')->firstOrFail();
    }

    public function test_admin_anula_una_venta_de_contado_y_devuelve_el_stock(): void
    {
        $producto = $this->producto(stock: 10, precio: 1500);
        $venta = $this->venderContado($producto, 3);
        $this->assertSame(7, $producto->fresh()->stock_actual);

        $this->actingAs($this->admin())
            ->post(route('ventas.anular', $venta), ['motivo' => 'Cliente devolvió el producto'])
            ->assertRedirect(route('ventas.show', $venta));

        $venta->refresh();
        $this->assertSame(Venta::ESTADO_ANULADA, $venta->estado);
        $this->assertSame('Cliente devolvió el producto', $venta->motivo_anulacion);
        $this->assertNotNull($venta->anulada_por);
        $this->assertSame(10, $producto->fresh()->stock_actual);
        $this->assertDatabaseHas('movimientos_inventario', [
            'venta_id' => $venta->id,
            'tipo' => MovimientoInventario::TIPO_ENTRADA,
            'cantidad' => 3,
        ]);
    }

    public function test_anular_una_venta_fiada_descuenta_la_deuda_del_cliente(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto(stock: 10, precio: 4000);
        $venta = $this->venderFiado($cliente, $producto, 2);
        $this->assertEquals(8000, (float) $cliente->fresh()->saldo);

        $this->actingAs($this->admin())
            ->post(route('ventas.anular', $venta), ['motivo' => 'Venta registrada por error'])
            ->assertRedirect();

        $this->assertEquals(0, (float) $cliente->fresh()->saldo);
        $this->assertSame(10, $producto->fresh()->stock_actual);
    }

    public function test_no_se_puede_anular_una_venta_que_ya_tiene_abonos(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto(stock: 10, precio: 4000);
        $venta = $this->venderFiado($cliente, $producto, 2);

        $this->actingAs($this->empleado())->post(route('ventas.abonos.store', $venta), [
            'monto' => 1000,
            'metodo_pago' => 'efectivo',
        ])->assertRedirect();

        $this->actingAs($this->admin())
            ->post(route('ventas.anular', $venta), ['motivo' => 'Quiero anularla ahora'])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(Venta::ESTADO_PARCIAL, $venta->fresh()->estado);
        $this->assertEquals(7000, (float) $cliente->fresh()->saldo);
        $this->assertSame(8, $producto->fresh()->stock_actual);
    }

    public function test_empleado_no_puede_anular_una_venta(): void
    {
        $producto = $this->producto(stock: 10);
        $venta = $this->venderContado($producto, 1);

        $this->actingAs($this->empleado())
            ->post(route('ventas.anular', $venta), ['motivo' => 'Quiero anularla'])
            ->assertForbidden();

        $this->assertSame(Venta::ESTADO_PAGADA, $venta->fresh()->estado);
    }

    public function test_una_venta_anulada_no_se_puede_volver_a_anular(): void
    {
        $producto = $this->producto(stock: 10);
        $venta = $this->venderContado($producto, 1);

        $this->actingAs($this->admin())->post(route('ventas.anular', $venta), ['motivo' => 'Primera anulación']);

        $this->actingAs($this->admin())
            ->post(route('ventas.anular', $venta), ['motivo' => 'Segunda anulación'])
            ->assertForbidden();

        // Stock inicial 10: se vendió 1 (9), se anuló (10) y el segundo intento no cambia nada.
        $this->assertSame(10, $producto->fresh()->stock_actual);
    }

    public function test_una_venta_anulada_no_admite_abonos(): void
    {
        $cliente = $this->cliente();
        $producto = $this->producto(stock: 10, precio: 4000);
        $venta = $this->venderFiado($cliente, $producto, 1);

        $this->actingAs($this->admin())->post(route('ventas.anular', $venta), ['motivo' => 'Venta duplicada']);

        $this->actingAs($this->empleado())->post(route('ventas.abonos.store', $venta), [
            'monto' => 100,
            'metodo_pago' => 'efectivo',
        ])->assertSessionHas('error');

        $this->assertDatabaseCount('abonos', 0);
        $this->assertEquals(0, (float) $cliente->fresh()->saldo);
    }

    public function test_el_motivo_de_la_anulacion_es_obligatorio(): void
    {
        $producto = $this->producto(stock: 10);
        $venta = $this->venderContado($producto, 1);

        $this->actingAs($this->admin())
            ->post(route('ventas.anular', $venta), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->assertSame(Venta::ESTADO_PAGADA, $venta->fresh()->estado);
    }

    public function test_la_venta_anulada_no_cuenta_en_las_ventas_de_hoy(): void
    {
        $producto = $this->producto(stock: 10, precio: 1500);
        $venta = $this->venderContado($producto, 1);

        $this->actingAs($this->admin())->get(route('dashboard'))->assertViewHas('ventasHoyCantidad', 1);

        $this->actingAs($this->admin())->post(route('ventas.anular', $venta), ['motivo' => 'Error de cobro']);

        $this->actingAs($this->admin())->get(route('dashboard'))->assertViewHas('ventasHoyCantidad', 0);
    }

    public function test_el_recibo_se_muestra_al_personal_y_marca_las_ventas_anuladas(): void
    {
        $producto = $this->producto(stock: 10, precio: 1500);
        $venta = $this->venderContado($producto, 2);

        $this->actingAs($this->empleado())
            ->get(route('ventas.recibo', $venta))
            ->assertOk()
            ->assertSee('Recibo de venta #'.$venta->id)
            ->assertDontSee('ANULADA');

        $this->actingAs($this->admin())->post(route('ventas.anular', $venta), ['motivo' => 'Error de cobro']);

        $this->actingAs($this->empleado())
            ->get(route('ventas.recibo', $venta))
            ->assertOk()
            ->assertSee('ANULADA');
    }
}
