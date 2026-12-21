<?php

namespace Tests\Feature\Pasos;

use App\Models\Entrega;
use App\Models\User;
use App\Services\PasosPedidoService;

/**
 * Spec 004 · RF-18: solo el coordinador (admin u operador) hace los pasos;
 * el repartidor solo cierra sus propias entregas.
 */
class PermisosPasosTest extends PasosTestCase
{
    public function test_el_operador_puede_confirmar(): void
    {
        $operador = tap(User::factory()->create())->assignRole('operador');
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($operador)->post(route('pedidos.confirmar', $pedido))->assertRedirect();
        $this->assertSame('confirmado', $pedido->fresh()->estado);
    }

    public function test_el_repartidor_no_hace_pasos_del_coordinador(): void
    {
        $repartidor = $this->repartidorConUsuario();
        $pedido = $this->pedidoDeMarta(true, '2026-12-21');

        foreach (['pedidos.confirmar', 'pedidos.aceptar-olvide', 'pedidos.rechazar', 'pedidos.despachar', 'pedidos.proponer-fecha'] as $ruta) {
            $this->actingAs($repartidor->user)->post(route($ruta, $pedido), ['motivo' => 'x'])->assertForbidden();
        }
        $this->actingAs($repartidor->user)->post(route('pedidos.cambiar-estado', $pedido), ['estado' => 'cancelado'])->assertForbidden();
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_un_repartidor_no_cierra_la_entrega_de_otro(): void
    {
        $pedido = $this->pedidoDeMarta();
        $pasos = app(PasosPedidoService::class);
        $pasos->confirmar($pedido, $this->admin());
        $pedido->load('items');
        $dueno = $this->repartidorConUsuario('1036000001');
        $pasos->despachar($pedido, $this->admin(), $pedido->items->mapWithKeys(
            fn ($i) => [$i->id => $i->forma === 'unidad' ? $i->cantidad : $i->gramos]
        )->all(), $dueno->id);

        $otro = $this->repartidorConUsuario('1036000002');

        $this->actingAs($otro->user)
            ->post(route('repartidor.actualizar', Entrega::sole()), ['estado' => 'entregado', 'metodo' => 'efectivo'])
            ->assertForbidden();
        $this->assertSame('en_camino', $pedido->fresh()->estado);
    }
}
