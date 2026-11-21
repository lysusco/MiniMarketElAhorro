<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuReportesTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_administrador_ve_la_seccion_reportes_con_sus_tres_informes(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Productos con stock bajo')
            ->assertSee('Ventas por fecha')
            ->assertSee('Cartera de clientes')
            ->assertSee(route('productos.index', ['stock_bajo' => 1]), false)
            ->assertSee(route('reportes.index').'#ventas-por-fecha', false)
            ->assertSee(route('reportes.index').'#cartera', false);
    }

    public function test_el_empleado_no_ve_la_seccion_de_reportes(): void
    {
        $empleado = User::factory()->create(['role' => User::ROLE_EMPLEADO, 'activo' => true]);

        $this->actingAs($empleado)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Cartera de clientes')
            ->assertDontSee('Ventas por fecha');
    }

    public function test_la_pagina_de_reportes_tiene_las_secciones_a_las_que_enlaza_el_menu(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'activo' => true]);

        $this->actingAs($admin)->get(route('reportes.index'))
            ->assertOk()
            ->assertSee('id="ventas-por-fecha"', false)
            ->assertSee('id="cartera"', false);
    }
}
