<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerarReporteTest extends TestCase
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

    public function test_generar_descarga_el_reporte_elegido_en_el_formato_elegido(): void
    {
        $respuesta = $this->actingAs($this->admin())
            ->get(route('reportes.generar', ['tipo' => 'cartera', 'formato' => 'csv']));

        $respuesta->assertOk();
        $this->assertStringContainsString('text/csv', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('Cliente;Identificación', $respuesta->streamedContent());
    }

    public function test_generar_ventas_por_fecha_en_excel_para_el_periodo_elegido(): void
    {
        $respuesta = $this->actingAs($this->admin())->get(route('reportes.generar', [
            'tipo' => 'ventas',
            'formato' => 'xlsx',
            'desde' => now()->startOfMonth()->toDateString(),
            'hasta' => now()->toDateString(),
        ]));

        $respuesta->assertOk();
        $this->assertStringContainsString('spreadsheetml', $respuesta->headers->get('Content-Type'));
    }

    public function test_generar_ventas_con_fechas_invertidas_muestra_error(): void
    {
        $this->actingAs($this->admin())
            ->get(route('reportes.generar', [
                'tipo' => 'ventas',
                'formato' => 'pdf',
                'desde' => '2026-11-10',
                'hasta' => '2026-11-01',
            ]))
            ->assertSessionHasErrors('hasta');
    }

    public function test_generar_sin_elegir_reporte_ni_formato_muestra_errores(): void
    {
        $this->actingAs($this->admin())
            ->get(route('reportes.generar'))
            ->assertSessionHasErrors(['tipo', 'formato']);
    }

    public function test_generar_un_reporte_que_no_existe_muestra_error(): void
    {
        $this->actingAs($this->admin())
            ->get('/reportes/generar?tipo=usuarios&formato=csv')
            ->assertSessionHasErrors('tipo');
    }

    public function test_el_empleado_no_puede_generar_reportes(): void
    {
        $this->actingAs($this->empleado())
            ->get(route('reportes.generar', ['tipo' => 'cartera', 'formato' => 'csv']))
            ->assertForbidden();
    }
}
