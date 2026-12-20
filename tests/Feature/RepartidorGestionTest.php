<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prueba T16 (2026-12-20), pedido de sebastian: eliminar repartidores desde el admin
 * y que un repartidor con su propio usuario entre directo a "Mis Entregas".
 */
class RepartidorGestionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.admin.name' => 'Sebastián',
            'app.admin.email' => 'dueno@ejemplo.co',
            'app.admin.password' => 'clave-de-prueba-123',
        ]);
        $this->seed();
        $this->admin = User::sole();
    }

    private function repartidor(array $datos = []): Repartidor
    {
        return Repartidor::create($datos + [
            'nombre' => 'Andrés', 'apellido' => 'Socio', 'dni' => '1036999888',
            'telefono' => '3015556677', 'tipo_vehiculo' => 'moto',
            'estado' => 'disponible', 'activo' => true,
        ]);
    }

    public function test_el_detalle_tiene_el_boton_eliminar(): void
    {
        $repartidor = $this->repartidor();

        $this->actingAs($this->admin)->get(route('repartidores.show', $repartidor))
            ->assertOk()
            ->assertSee(route('repartidores.destroy', $repartidor))
            ->assertSee('Eliminar');
    }

    public function test_un_repartidor_sin_entregas_se_elimina(): void
    {
        $repartidor = $this->repartidor();

        $this->actingAs($this->admin)->delete(route('repartidores.destroy', $repartidor))
            ->assertRedirect(route('repartidores.index'));

        $this->assertSoftDeleted($repartidor);
    }

    public function test_un_repartidor_con_entregas_solo_se_desactiva(): void
    {
        $repartidor = $this->repartidor();
        $cliente = Cliente::create([
            'nombre' => 'Marta', 'telefono' => '3009876543',
            'direccion' => 'Calle 38 Sur # 40-10, Envigado', 'tipo' => 'regular',
        ]);
        $pedido = Pedido::create([
            'numero' => 'PED-1', 'cliente_id' => $cliente->id, 'user_id' => $this->admin->id,
            'direccion_entrega' => $cliente->direccion, 'estado' => 'entregado', 'tipo_pago' => 'efectivo',
        ]);
        Entrega::create([
            'pedido_id' => $pedido->id, 'repartidor_id' => $repartidor->id, 'asignado_por' => $this->admin->id,
            'estado' => 'entregado', 'fecha_asignacion' => now(),
        ]);

        $this->actingAs($this->admin)->delete(route('repartidores.destroy', $repartidor))
            ->assertRedirect(route('repartidores.index'));

        $repartidor->refresh();
        $this->assertNull($repartidor->deleted_at);
        $this->assertFalse($repartidor->activo);
    }

    public function test_un_operador_no_puede_eliminar(): void
    {
        $operador = tap(User::factory()->create())->assignRole('operador');
        $repartidor = $this->repartidor();

        $this->actingAs($operador)->delete(route('repartidores.destroy', $repartidor))->assertForbidden();
        $this->assertNotSoftDeleted($repartidor);
    }

    public function test_un_repartidor_con_usuario_entra_directo_a_mis_entregas(): void
    {
        $usuario = User::factory()->create(['email' => 'socio@ejemplo.co', 'password' => 'clave-socio-123']);
        $usuario->assignRole('repartidor');
        $this->repartidor(['user_id' => $usuario->id]);

        $this->post(route('login'), ['email' => 'socio@ejemplo.co', 'password' => 'clave-socio-123'])
            ->assertRedirect(route('repartidor.index'));

        $this->get('/')->assertRedirect(route('repartidor.index'));
        $this->get(route('repartidor.index'))->assertOk()->assertSee('Mis Entregas');
    }

    public function test_el_panel_del_repartidor_se_ve_bien(): void
    {
        $usuario = tap(User::factory()->create())->assignRole('repartidor');
        $repartidor = $this->repartidor(['user_id' => $usuario->id]);
        $cliente = Cliente::create([
            'nombre' => 'Jonathan', 'telefono' => '3011368621',
            'direccion' => 'Cra 41 # 40 Sur 15, Envigado', 'tipo' => 'regular',
        ]);
        $pedido = Pedido::create([
            'numero' => 'PED-2', 'cliente_id' => $cliente->id, 'user_id' => $this->admin->id,
            'direccion_entrega' => $cliente->direccion, 'estado' => 'en_camino', 'tipo_pago' => 'efectivo', 'total' => 35400,
        ]);
        $entrega = Entrega::create([
            'pedido_id' => $pedido->id, 'repartidor_id' => $repartidor->id, 'asignado_por' => $this->admin->id,
            'estado' => 'asignado', 'fecha_asignacion' => now(),
        ]);

        $html = $this->actingAs($usuario)->get(route('repartidor.index'))->assertOk()
            ->assertSee(route('repartidor.entrega', $entrega))
            ->assertSee('tel:3011368621', false)
            ->assertDontSee(route('dashboard'))
            ->getContent();

        // Un enlace dentro de otro enlace desarma la tarjeta en el navegador.
        $this->assertDoesNotMatchRegularExpression('#<a\b(?:(?!</a>).)*<a\b#s', $html);
    }

    public function test_el_admin_sigue_entrando_al_panel(): void
    {
        $this->post(route('login'), ['email' => 'dueno@ejemplo.co', 'password' => 'clave-de-prueba-123'])
            ->assertRedirect(route('dashboard'));
    }
}
