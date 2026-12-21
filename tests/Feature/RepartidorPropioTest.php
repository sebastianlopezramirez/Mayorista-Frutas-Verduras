<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Spec 001 · T16: al inicio los domicilios los hacen sebastian y su socio (docs/brief.md),
 * así que el administrador debe poder registrarse como repartidor, recibir un pedido
 * y marcarlo como entregado desde "Mis Entregas".
 */
class RepartidorPropioTest extends TestCase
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

    private function registrarseComoRepartidor(): Repartidor
    {
        $this->actingAs($this->admin)->post(route('repartidores.store'), [
            'user_id' => $this->admin->id,
            'nombre' => 'Sebastián',
            'apellido' => 'López',
            'dni' => '1036123456',
            'telefono' => '3001234567',
            'tipo_vehiculo' => 'moto',
        ])->assertSessionHasNoErrors();

        return Repartidor::sole();
    }

    private function pedidoAsignado(Repartidor $repartidor): Pedido
    {
        $cliente = Cliente::create([
            'nombre' => 'Marta', 'telefono' => '3009876543',
            'direccion' => 'Calle 38 Sur # 40-10, Envigado', 'tipo' => 'regular',
        ]);

        $this->actingAs($this->admin)->post(route('pedidos.store'), [
            'cliente_id' => $cliente->id,
            'direccion_entrega' => $cliente->direccion,
            'tipo_pago' => 'efectivo',
            'costo_delivery' => 5000,
            'items' => [['producto_id' => Producto::first()->id, 'cantidad' => 2]],
        ])->assertSessionHasNoErrors();

        // Spec 004: confirmar y despachar (peso real + repartidor).
        $pedido = Pedido::sole();
        $this->actingAs($this->admin)->post(route('pedidos.confirmar', $pedido))->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('pedidos.despachar', $pedido), [
            'reales' => [$pedido->items()->first()->id => '2'],
            'repartidor_id' => $repartidor->id,
        ])->assertSessionHasNoErrors();

        return $pedido;
    }

    public function test_el_admin_aparece_para_vincularse_como_repartidor(): void
    {
        $this->actingAs($this->admin)->get(route('repartidores.create'))
            ->assertOk()
            ->assertSee('dueno@ejemplo.co');
    }

    public function test_el_admin_vinculado_ve_mis_entregas_en_el_menu(): void
    {
        $this->actingAs($this->admin)->get(route('dashboard'))
            ->assertDontSee('Mis Entregas');

        $this->registrarseComoRepartidor();

        $this->actingAs($this->admin->fresh())->get(route('dashboard'))
            ->assertSee('Mis Entregas');
    }

    public function test_se_ven_el_detalle_y_la_edicion_del_repartidor(): void
    {
        $repartidor = $this->registrarseComoRepartidor();

        $this->actingAs($this->admin)->get(route('repartidores.show', $repartidor))
            ->assertOk()->assertSee('Sebastián López');
        $this->actingAs($this->admin)->get(route('repartidores.edit', $repartidor))
            ->assertOk()->assertSee('1036123456');
    }

    public function test_un_repartidor_sin_cuenta_se_vincula_al_editarlo(): void
    {
        $this->actingAs($this->admin)->post(route('repartidores.store'), [
            'nombre' => 'Sebastián', 'apellido' => 'López', 'dni' => '1036123456',
            'telefono' => '3001234567', 'tipo_vehiculo' => 'moto',
        ])->assertSessionHasNoErrors();
        $repartidor = Repartidor::sole();
        $this->assertNull($repartidor->user_id);

        $this->actingAs($this->admin)->get(route('repartidores.edit', $repartidor))
            ->assertOk()->assertSee('dueno@ejemplo.co');

        $this->actingAs($this->admin)->put(route('repartidores.update', $repartidor), [
            'user_id' => $this->admin->id,
            'nombre' => 'Sebastián', 'apellido' => 'López', 'dni' => '1036123456',
            'telefono' => '3001234567', 'tipo_vehiculo' => 'moto', 'estado' => 'disponible', 'activo' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame($this->admin->id, $repartidor->fresh()->user_id);
    }

    public function test_el_admin_repartidor_entrega_su_pedido(): void
    {
        $repartidor = $this->registrarseComoRepartidor();
        $pedido = $this->pedidoAsignado($repartidor);

        $this->actingAs($this->admin)->get(route('repartidor.index'))
            ->assertOk()
            ->assertSee($pedido->numero);

        $entrega = Entrega::sole();
        $this->actingAs($this->admin)->post(route('repartidor.actualizar', $entrega), ['estado' => 'entregado', 'metodo' => 'efectivo'])
            ->assertSessionHasNoErrors();
        $this->assertSame('pagado', $pedido->fresh()->estado_pago);

        $this->assertSame('entregado', $pedido->fresh()->estado);
        $this->assertSame('entregado', $entrega->fresh()->estado);
        $this->assertSame('disponible', $repartidor->fresh()->estado);
    }
}
