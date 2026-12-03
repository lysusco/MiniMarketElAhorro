<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Reportes\VentasReporte;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentasFechaReporteTest extends TestCase
{
    use RefreshDatabase;

    private function empleado(): User
    {
        return User::factory()->create(['role' => User::ROLE_EMPLEADO, 'activo' => true]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);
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

    public function test_una_venta_puede_registrarse_con_la_fecha_de_ayer(): void
    {
        $producto = $this->producto();
        $ayer = now()->subDay()->toDateString();

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'fecha' => $ayer,
            'metodo_pago' => 'transferencia',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ])->assertRedirect();

        $venta = Venta::firstOrFail();
        $this->assertSame($ayer, $venta->fecha->toDateString());
        $this->assertSame('transferencia', $venta->metodo_pago);
        $this->assertSame($ayer, MovimientoInventario::where('venta_id', $venta->id)->firstOrFail()->fecha->toDateString());
    }

    public function test_no_se_aceptan_fechas_futuras_ni_de_hace_mas_de_siete_dias(): void
    {
        $producto = $this->producto();
        $empleado = $this->empleado();

        $this->actingAs($empleado)->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'fecha' => now()->addDay()->toDateString(),
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ])->assertSessionHasErrors('fecha');

        $this->actingAs($empleado)->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'fecha' => now()->subDays(8)->toDateString(),
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ])->assertSessionHasErrors('fecha');

        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(10, $producto->fresh()->stock_actual);
    }

    public function test_una_venta_de_contado_sin_medio_de_pago_queda_en_efectivo(): void
    {
        $producto = $this->producto();

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ])->assertRedirect();

        $this->assertSame('efectivo', Venta::firstOrFail()->metodo_pago);
    }

    public function test_el_reporte_de_ventas_se_descarga_en_csv_y_excel_para_el_periodo(): void
    {
        $producto = $this->producto(precio: 1500);
        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ]);

        $parametros = [
            'desde' => now()->startOfMonth()->toDateString(),
            'hasta' => now()->toDateString(),
        ];

        $csv = $this->actingAs($this->admin())
            ->get(route('reportes.descargar', ['tipo' => 'ventas', 'formato' => 'csv'] + $parametros));
        $csv->assertOk();
        $this->assertStringContainsString('Fecha;Ventas;Contado;Fiado;Total', $csv->streamedContent());

        $xlsx = $this->actingAs($this->admin())
            ->get(route('reportes.descargar', ['tipo' => 'ventas', 'formato' => 'xlsx'] + $parametros));
        $xlsx->assertOk();
        $this->assertStringContainsString('spreadsheetml', $xlsx->headers->get('Content-Type'));
    }

    public function test_el_reporte_de_ventas_no_suma_las_anuladas(): void
    {
        $admin = $this->admin();
        $producto = $this->producto(precio: 1000);

        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 1]],
        ]);
        $this->actingAs($this->empleado())->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [['producto_id' => $producto->id, 'cantidad' => 2]],
        ]);
        $anulada = Venta::latest('id')->firstOrFail();

        $this->actingAs($admin)->post(route('ventas.anular', $anulada), ['motivo' => 'Error de cobro']);

        $resumen = collect(VentasReporte::datos(now()->startOfMonth(), now())['resumen'])->keyBy('etiqueta');

        $this->assertEquals(1000, $resumen['Total vendido']['valor']);
        $this->assertEquals(1, $resumen['Anuladas en el período']['valor']);
    }

    public function test_un_periodo_con_fecha_final_anterior_a_la_inicial_se_rechaza(): void
    {
        $this->actingAs($this->admin())
            ->get(route('reportes.index', ['desde' => '2026-11-10', 'hasta' => '2026-11-01']))
            ->assertSessionHasErrors('hasta');
    }

    public function test_el_empleado_no_descarga_el_reporte_de_ventas(): void
    {
        $this->actingAs($this->empleado())
            ->get(route('reportes.descargar', ['tipo' => 'ventas', 'formato' => 'csv']))
            ->assertForbidden();
    }
}
