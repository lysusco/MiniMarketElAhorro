<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportesTest extends TestCase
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

    private function datosDeCartera(): void
    {
        $admin = $this->admin();
        $categoria = Categoria::create(['nombre' => 'Abarrotes', 'activo' => true]);

        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Panela ñandú',
            'codigo' => 'PAN-1',
            'precio_compra' => 1000,
            'precio_venta' => 1500,
            'stock_actual' => 4,
            'stock_minimo' => 5,
            'activo' => true,
        ]);

        $cliente = Cliente::create([
            'nombre' => 'María Pérez',
            'identificacion' => '1098765432',
            'limite_credito' => 100000,
            'saldo' => 12000,
            'activo' => true,
        ]);

        Venta::create([
            'cliente_id' => $cliente->id,
            'user_id' => $admin->id,
            'fecha' => now()->toDateString(),
            'tipo_venta' => 'fiado',
            'subtotal' => 12000,
            'total' => 12000,
            'estado' => 'pendiente',
        ]);
    }

    public function test_el_administrador_descarga_la_cartera_en_csv_con_separador_punto_y_coma(): void
    {
        $this->datosDeCartera();

        $respuesta = $this->actingAs($this->admin())->get(route('reportes.descargar', ['tipo' => 'cartera', 'formato' => 'csv']));

        $respuesta->assertOk();
        $this->assertStringContainsString('text/csv', $respuesta->headers->get('Content-Type'));
        $contenido = $respuesta->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido, 'El CSV debe incluir BOM para que Excel lea las tildes.');
        $this->assertStringContainsString('María Pérez', $contenido);
        $this->assertStringContainsString('Cliente;Identificación', $contenido);
        $this->assertStringContainsString('12000,00', $contenido);
    }

    public function test_un_texto_que_parece_formula_se_exporta_como_texto(): void
    {
        $categoria = Categoria::create(['nombre' => 'Varios', 'activo' => true]);
        Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => '=HYPERLINK("http://ejemplo.com")',
            'codigo' => 'FX-1',
            'precio_compra' => 100,
            'precio_venta' => 200,
            'stock_actual' => 3,
            'stock_minimo' => 1,
            'activo' => true,
        ]);
        $admin = $this->admin();

        // CSV: se antepone un apóstrofo para que Excel no lo ejecute.
        $csv = $this->actingAs($admin)
            ->get(route('reportes.descargar', ['tipo' => 'inventario', 'formato' => 'csv']))
            ->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        // Excel: la celda queda guardada como texto, no como fórmula.
        $xlsx = $this->actingAs($admin)
            ->get(route('reportes.descargar', ['tipo' => 'inventario', 'formato' => 'xlsx']))
            ->streamedContent();
        $ruta = tempnam(sys_get_temp_dir(), 'inv').'.xlsx';
        file_put_contents($ruta, $xlsx);

        $celda = IOFactory::load($ruta)->getActiveSheet()->getCell('B2');
        $this->assertSame('=HYPERLINK("http://ejemplo.com")', $celda->getValue());
        $this->assertSame(DataType::TYPE_STRING, $celda->getDataType());

        @unlink($ruta);
    }

    public function test_el_administrador_descarga_el_inventario_en_excel(): void
    {
        $this->datosDeCartera();

        $respuesta = $this->actingAs($this->admin())->get(route('reportes.descargar', ['tipo' => 'inventario', 'formato' => 'xlsx']));

        $respuesta->assertOk();
        $this->assertStringContainsString('spreadsheetml', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $respuesta->headers->get('Content-Disposition'));
        // Un .xlsx es un zip: empieza con la firma PK.
        $this->assertStringStartsWith('PK', $respuesta->streamedContent());
    }

    public function test_el_administrador_descarga_la_cartera_en_pdf(): void
    {
        $this->datosDeCartera();

        $respuesta = $this->actingAs($this->admin())->get(route('reportes.descargar', ['tipo' => 'cartera', 'formato' => 'pdf']));

        $respuesta->assertOk();
        $this->assertSame('application/pdf', $respuesta->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_el_inventario_en_pdf_tambien_se_genera(): void
    {
        $this->datosDeCartera();

        $respuesta = $this->actingAs($this->admin())->get(route('reportes.descargar', ['tipo' => 'inventario', 'formato' => 'pdf']));

        $respuesta->assertOk();
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_el_empleado_no_puede_ver_ni_descargar_reportes(): void
    {
        $empleado = $this->empleado();

        $this->actingAs($empleado)->get(route('reportes.index'))->assertForbidden();
        $this->actingAs($empleado)->get(route('reportes.descargar', ['tipo' => 'cartera', 'formato' => 'csv']))->assertForbidden();
    }

    public function test_tipos_y_formatos_desconocidos_responden_404(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/reportes/usuarios/csv')->assertNotFound();
        $this->actingAs($admin)->get('/reportes/cartera/docx')->assertNotFound();
    }

    public function test_la_pagina_de_reportes_muestra_las_seis_descargas(): void
    {
        $this->actingAs($this->admin())->get(route('reportes.index'))
            ->assertOk()
            ->assertSee(route('reportes.descargar', ['tipo' => 'cartera', 'formato' => 'pdf']), false)
            ->assertSee(route('reportes.descargar', ['tipo' => 'inventario', 'formato' => 'xlsx']), false)
            ->assertSee(route('reportes.descargar', ['tipo' => 'inventario', 'formato' => 'csv']), false);
    }
}
