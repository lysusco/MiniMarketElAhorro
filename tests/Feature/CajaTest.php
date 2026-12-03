<?php

namespace Tests\Feature;

use App\Models\Abono;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CajaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);
    }

    private function venta(array $datos): Venta
    {
        return Venta::create($datos + [
            'user_id' => $this->admin()->id,
            'fecha' => now()->toDateString(),
            'subtotal' => $datos['total'],
            'descuento' => 0,
        ]);
    }

    public function test_la_caja_suma_el_cobro_por_medio_de_pago_y_los_abonos(): void
    {
        $admin = $this->admin();
        $cliente = Cliente::create([
            'nombre' => 'María López',
            'identificacion' => '1098765432',
            'limite_credito' => 50000,
            'saldo' => 2200,
            'activo' => true,
        ]);

        $this->venta(['tipo_venta' => 'contado', 'metodo_pago' => 'efectivo', 'total' => 1000, 'estado' => 'pagada']);
        $this->venta(['tipo_venta' => 'contado', 'metodo_pago' => 'transferencia', 'total' => 2000, 'estado' => 'pagada']);
        // Venta de contado sin medio registrado (dato anterior): cuenta como efectivo.
        $this->venta(['tipo_venta' => 'contado', 'metodo_pago' => null, 'total' => 500, 'estado' => 'pagada']);

        $fiado = $this->venta([
            'cliente_id' => $cliente->id,
            'tipo_venta' => 'fiado',
            'total' => 3000,
            'estado' => 'parcial',
        ]);
        Abono::create([
            'venta_id' => $fiado->id,
            'user_id' => $admin->id,
            'fecha' => now()->toDateString(),
            'monto' => 800,
            'metodo_pago' => 'efectivo',
        ]);

        // Una venta anulada no suma a la caja.
        $this->venta(['tipo_venta' => 'contado', 'metodo_pago' => 'efectivo', 'total' => 9000, 'estado' => Venta::ESTADO_ANULADA]);

        $respuesta = $this->actingAs($admin)->get(route('caja.index'));

        $respuesta->assertOk();
        $this->assertEquals(2300, $respuesta->viewData('efectivoEsperado'));
        $this->assertEquals(2000, $respuesta->viewData('porMetodo')['transferencia']['total']);
        $this->assertEquals(3000, $respuesta->viewData('fiadoTotal'));
        $this->assertEquals(800, $respuesta->viewData('abonosTotal'));
        $this->assertEquals(1, $respuesta->viewData('anuladasCantidad'));
    }

    public function test_el_arqueo_calcula_la_diferencia_contra_el_efectivo_esperado(): void
    {
        $this->venta(['tipo_venta' => 'contado', 'metodo_pago' => 'efectivo', 'total' => 1000, 'estado' => 'pagada']);

        $faltan = $this->actingAs($this->admin())->get(route('caja.index', ['efectivo_contado' => 950]));
        $this->assertEquals(-50, $faltan->viewData('diferencia'));

        $cuadra = $this->actingAs($this->admin())->get(route('caja.index', ['efectivo_contado' => 1000]));
        $this->assertEquals(0, $cuadra->viewData('diferencia'));
    }

    public function test_el_empleado_puede_ver_la_caja_y_el_cliente_no(): void
    {
        $empleado = User::factory()->create(['role' => User::ROLE_EMPLEADO, 'activo' => true]);
        $cliente = User::factory()->create(['role' => User::ROLE_CLIENTE, 'activo' => true]);

        $this->actingAs($empleado)->get(route('caja.index'))->assertOk();
        $this->actingAs($cliente)->get(route('caja.index'))->assertForbidden();
    }
}
