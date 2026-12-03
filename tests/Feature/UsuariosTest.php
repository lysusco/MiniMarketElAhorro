<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosTest extends TestCase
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

    private function datosEmpleado(array $extra = []): array
    {
        return array_merge([
            'name' => 'Laura Empleada',
            'email' => 'laura@minimercado.com',
            'identificacion' => '2000000001',
            'role' => 'empleado',
            'password' => 'clave-segura',
            'password_confirmation' => 'clave-segura',
        ], $extra);
    }

    public function test_admin_crea_un_empleado_con_la_contrasena_cifrada(): void
    {
        $this->actingAs($this->admin())
            ->post(route('usuarios.store'), $this->datosEmpleado())
            ->assertRedirect(route('usuarios.index'));

        $usuario = User::where('email', 'laura@minimercado.com')->firstOrFail();
        $this->assertSame(User::ROLE_EMPLEADO, $usuario->role);
        $this->assertTrue($usuario->activo);
        $this->assertTrue(Hash::check('clave-segura', $usuario->password));
    }

    public function test_empleado_no_puede_gestionar_usuarios(): void
    {
        $empleado = $this->empleado();

        $this->actingAs($empleado)->get(route('usuarios.index'))->assertForbidden();
        $this->actingAs($empleado)->post(route('usuarios.store'), $this->datosEmpleado())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'laura@minimercado.com']);
    }

    public function test_el_admin_no_puede_desactivar_su_propia_cuenta(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('usuarios.toggleActivo', $admin))
            ->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->activo);
    }

    public function test_el_admin_no_puede_quitarse_el_rol_de_administrador(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('usuarios.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'empleado',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame(User::ROLE_ADMIN, $admin->fresh()->role);
    }

    public function test_un_usuario_desactivado_no_puede_iniciar_sesion(): void
    {
        User::factory()->create([
            'email' => 'inactivo@minimercado.com',
            'password' => 'clave-segura-123',
            'role' => User::ROLE_EMPLEADO,
            'activo' => false,
        ]);

        $this->post(route('login'), [
            'login' => 'inactivo@minimercado.com',
            'password' => 'clave-segura-123',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_un_cliente_inicia_sesion_y_va_a_su_panel(): void
    {
        $usuario = User::factory()->create([
            'email' => 'cliente@correo.com',
            'password' => 'clave-cliente-1',
            'role' => User::ROLE_CLIENTE,
            'activo' => true,
        ]);
        Cliente::create([
            'user_id' => $usuario->id,
            'nombre' => 'Cliente Prueba',
            'identificacion' => '555',
            'limite_credito' => 0,
            'saldo' => 0,
            'activo' => true,
        ]);

        $this->post(route('login'), [
            'login' => 'cliente@correo.com',
            'password' => 'clave-cliente-1',
        ])->assertRedirect(route('cliente.panel'));
    }

    public function test_admin_crea_el_acceso_al_portal_de_un_cliente(): void
    {
        $cliente = Cliente::create([
            'nombre' => 'Rosa Pinto',
            'identificacion' => '45.678.901',
            'limite_credito' => 0,
            'saldo' => 0,
            'activo' => true,
        ]);

        $this->actingAs($this->admin())
            ->post(route('clientes.acceso.store', $cliente), [
                'email' => 'rosa@correo.com',
                'password' => 'temporal-123',
            ])
            ->assertRedirect(route('clientes.show', $cliente));

        $cliente->refresh();
        $this->assertNotNull($cliente->user_id);
        $this->assertSame(User::ROLE_CLIENTE, $cliente->user->role);
        $this->assertSame('45.678.901', $cliente->user->identificacion);
    }

    public function test_no_se_crea_acceso_si_la_identificacion_ya_pertenece_a_otro_usuario(): void
    {
        User::factory()->create(['identificacion' => '45.678.901', 'role' => User::ROLE_EMPLEADO]);
        $cliente = Cliente::create([
            'nombre' => 'Rosa Pinto',
            'identificacion' => '45.678.901',
            'limite_credito' => 0,
            'saldo' => 0,
            'activo' => true,
        ]);

        $this->actingAs($this->admin())
            ->post(route('clientes.acceso.store', $cliente), [
                'email' => 'rosa@correo.com',
                'password' => 'temporal-123',
            ])
            ->assertSessionHas('error');

        $this->assertNull($cliente->fresh()->user_id);
    }

    public function test_empleado_no_puede_crear_acceso_al_portal(): void
    {
        $cliente = Cliente::create([
            'nombre' => 'Rosa Pinto',
            'identificacion' => '45.678.901',
            'limite_credito' => 0,
            'saldo' => 0,
            'activo' => true,
        ]);

        $this->actingAs($this->empleado())
            ->post(route('clientes.acceso.store', $cliente), [
                'email' => 'rosa@correo.com',
                'password' => 'temporal-123',
            ])
            ->assertForbidden();

        $this->assertNull($cliente->fresh()->user_id);
    }
}
