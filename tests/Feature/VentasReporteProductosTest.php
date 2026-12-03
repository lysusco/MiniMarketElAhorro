<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\User;
use App\Reportes\VentasReporte;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class VentasReporteProductosTest extends TestCase
{
    use RefreshDatabase;

    private function producto(string $nombre, float $precio): Producto
    {
        $categoria = Categoria::firstOrCreate(['nombre' => 'Abarrotes'], ['activo' => true]);

        return Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => $nombre,
            'codigo' => 'PRD-'.fake()->unique()->numerify('####'),
            'precio_compra' => $precio / 2,
            'precio_venta' => $precio,
            'stock_actual' => 10,
            'stock_minimo' => 2,
            'activo' => true,
        ]);
    }

    private function ventaConDosProductos(): void
    {
        $empleado = User::factory()->create(['role' => User::ROLE_EMPLEADO, 'activo' => true]);
        $arroz = $this->producto('Arroz Diana', 2000);
        $aceite = $this->producto('Aceite Girasol', 9000);

        $this->actingAs($empleado)->post(route('ventas.store'), [
            'tipo_venta' => 'contado',
            'items' => [
                ['producto_id' => $arroz->id, 'cantidad' => 2],
                ['producto_id' => $aceite->id, 'cantidad' => 1],
            ],
        ])->assertRedirect();
    }

    public function test_el_detalle_de_ventas_tiene_una_columna_con_los_productos_de_cada_venta(): void
    {
        $this->ventaConDosProductos();

        $datos = VentasReporte::datos(now()->startOfMonth(), now());
        $detalle = $datos['tablas']['Detalle de ventas'];

        $columna = array_search('Productos', $detalle['encabezados'], true);
        $this->assertNotFalse($columna, 'El detalle de ventas debe tener la columna Productos.');
        $this->assertStringContainsString('Arroz Diana x2', $detalle['filas'][0][$columna]);
        $this->assertStringContainsString('Aceite Girasol x1', $detalle['filas'][0][$columna]);
        $this->assertSame('moneda', $detalle['formatos'][count($detalle['encabezados']) - 1]);
    }

    public function test_el_excel_de_ventas_muestra_la_columna_productos_en_el_detalle(): void
    {
        $this->ventaConDosProductos();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);

        $respuesta = $this->actingAs($admin)->get(route('reportes.generar', [
            'tipo' => 'ventas',
            'formato' => 'xlsx',
            'desde' => now()->startOfMonth()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));
        $respuesta->assertOk();

        $ruta = tempnam(sys_get_temp_dir(), 'ventas').'.xlsx';
        file_put_contents($ruta, $respuesta->streamedContent());

        $hoja = IOFactory::load($ruta)->getSheetByName('Detalle de ventas');
        unlink($ruta);

        $this->assertNotNull($hoja, 'El Excel debe tener la hoja Detalle de ventas.');
        $this->assertSame('Productos', $hoja->getCell('D1')->getValue());
        $this->assertStringContainsString('Arroz Diana x2', (string) $hoja->getCell('D2')->getValue());
    }
}
