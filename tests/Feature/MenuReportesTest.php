<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuReportesTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_administrador_ve_una_sola_entrada_reportes_en_el_menu(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('>Reportes</span>', false)
            ->assertSee(route('reportes.index'), false)
            ->assertDontSee('Ventas por fecha')
            ->assertDontSee('Cartera de clientes')
            ->assertDontSee('Inventario valorizado');
    }

    public function test_reportes_aparece_arriba_del_menu_antes_de_ventas(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);

        $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();

        $posReportes = strpos($html, '>Reportes</span>');
        $posVentas = strpos($html, 'text-text-200/70">Ventas</p>');

        $this->assertNotFalse($posReportes, 'El menú debe mostrar Reportes.');
        $this->assertNotFalse($posVentas, 'El menú debe mostrar la sección Ventas.');
        $this->assertLessThan($posVentas, $posReportes, 'Reportes debe ir arriba de Ventas para verse sin scroll.');
    }

    public function test_el_empleado_no_ve_reportes_en_el_menu(): void
    {
        $empleado = User::factory()->create(['role' => User::ROLE_EMPLEADO, 'activo' => true]);

        $this->actingAs($empleado)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('>Reportes</span>', false)
            ->assertDontSee(route('reportes.index'), false);
    }

    public function test_la_pagina_reportes_tiene_un_solo_formulario_para_generar(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);

        $this->actingAs($admin)->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('action="'.route('reportes.generar').'"', false)
            ->assertSee('value="ventas"', false)
            ->assertSee('value="cartera"', false)
            ->assertSee('value="inventario"', false)
            ->assertSee('value="pdf"', false)
            ->assertSee('value="xlsx"', false)
            ->assertSee('value="csv"', false)
            ->assertSee('Generar reporte');
    }
}
