<?php

namespace Tests\Feature\Tienda;

use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\User;
use App\Services\PedidoClienteService;

/**
 * Spec 002 · RF-13, RF-16 y RF-21: el admin y el repartidor ven cómo y dónde entregar.
 */
class PedidoDatosEntregaTest extends TiendaTestCase
{
    private function pedidoDelCliente(bool $fueraDePlazo = true): Pedido
    {
        return app(PedidoClienteService::class)->confirmar($this->marta, [
            ['producto_id' => $this->tomate->id, 'forma' => 'unidad', 'cantidad' => 3],
        ], [
            'fecha' => '2026-12-23', 'franja' => '14:00-18:00', 'tipo_pago' => 'transferencia',
            'quien_recibe' => 'El portero', 'donde_dejar' => 'Portería torre 2', 'notas' => 'Llamar al llegar',
        ], $this->marta->direccion, $fueraDePlazo);
    }

    public function test_la_lista_del_admin_marca_origen_y_fuera_de_plazo(): void
    {
        $this->pedidoDelCliente();

        $this->actingAs(User::sole())->get(route('pedidos.index'))
            ->assertOk()
            ->assertSee('Fuera de plazo')
            ->assertSee('Celular');
    }

    public function test_el_detalle_del_admin_muestra_los_datos_de_entrega(): void
    {
        $pedido = $this->pedidoDelCliente(false);

        $this->actingAs(User::sole())->get(route('pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('23/12/2026')
            ->assertSee('14:00-18:00')
            ->assertSee('El portero')
            ->assertSee('Portería torre 2')
            ->assertSee('Pedido hecho por el cliente desde el celular')
            ->assertDontSee('Fuera de plazo');
    }

    public function test_el_repartidor_ve_franja_quien_recibe_y_donde_dejar(): void
    {
        $pedido = $this->pedidoDelCliente();
        $usuario = tap(User::factory()->create())->assignRole('repartidor');
        $repartidor = Repartidor::create([
            'user_id' => $usuario->id, 'nombre' => 'Andrés', 'apellido' => 'Socio', 'dni' => '1036999888',
            'telefono' => '3015556677', 'tipo_vehiculo' => 'moto', 'estado' => 'disponible', 'activo' => true,
        ]);
        $entrega = Entrega::create([
            'pedido_id' => $pedido->id, 'repartidor_id' => $repartidor->id, 'asignado_por' => User::first()->id,
            'estado' => 'asignado', 'fecha_asignacion' => now(),
        ]);

        $this->actingAs($usuario)->get(route('repartidor.entrega', $entrega))
            ->assertOk()
            ->assertSee('14:00-18:00')
            ->assertSee('El portero')
            ->assertSee('Portería torre 2')
            ->assertSee('3 und')
            ->assertSee('https://wa.me/573001234567', false)
            ->assertDontSee('wa.me/51', false);
    }
}
