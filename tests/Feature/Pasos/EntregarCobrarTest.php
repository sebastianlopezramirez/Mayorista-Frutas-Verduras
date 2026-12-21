<?php

namespace Tests\Feature\Pasos;

use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Services\Moneda;
use App\Services\PasosPedidoService;

/**
 * Spec 004 · RF-13, RF-14 y RF-15: el repartidor entrega y cobra el total final, o reporta que no pudo.
 */
class EntregarCobrarTest extends PasosTestCase
{
    private Repartidor $repartidor;

    private function enCamino(): Pedido
    {
        $pedido = $this->pedidoDeMarta();
        $pasos = app(PasosPedidoService::class);
        $pasos->confirmar($pedido, $this->admin());
        $pedido->load('items');
        $this->repartidor = $this->repartidorConUsuario();
        $libra = $pedido->items->firstWhere('forma', 'libra');
        $unidad = $pedido->items->firstWhere('forma', 'unidad');
        // 900 g de tomate y 3 unidades → baja $500.
        $pasos->despachar($pedido, $this->admin(), [$libra->id => 900, $unidad->id => 3], $this->repartidor->id);

        return $pedido->fresh();
    }

    public function test_mis_entregas_muestra_el_total_final_y_como_eligio_pagar(): void
    {
        $pedido = $this->enCamino();
        $entrega = Entrega::sole();

        $this->actingAs($this->repartidor->user)->get(route('repartidor.entrega', $entrega))
            ->assertOk()
            ->assertSee(Moneda::cop($pedido->total_final))
            ->assertSee('Llevas 1,8 lb')
            ->assertSee('El cliente eligió pagar:')
            ->assertSee('Entregado y cobrado');

        $this->actingAs($this->repartidor->user)->get(route('repartidor.index'))
            ->assertOk()->assertSee(Moneda::cop($pedido->total_final));
    }

    public function test_entregado_y_cobrado_registra_el_pago_por_el_total_final(): void
    {
        $pedido = $this->enCamino();
        $entrega = Entrega::sole();

        $this->actingAs($this->repartidor->user)
            ->post(route('repartidor.actualizar', $entrega), ['estado' => 'entregado', 'metodo' => 'transferencia'])
            ->assertRedirect(route('repartidor.index'))->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame('entregado', $pedido->estado);
        $this->assertSame('pagado', $pedido->estado_pago);
        $this->assertSame('transferencia', $pedido->tipo_pago);
        $pago = $pedido->pagos()->sole();
        $this->assertSame($pedido->total_final, (int) $pago->monto);
        $this->assertSame('transferencia', $pago->metodo);
        $this->assertSame('entregado', $entrega->fresh()->estado);
        $this->assertSame('disponible', $this->repartidor->fresh()->estado);
        $this->assertSame(['confirmado', 'en_camino', 'entregado'], $pedido->pasos()->pluck('a')->all());
    }

    public function test_pide_como_pago_el_cliente(): void
    {
        $this->enCamino();

        $this->actingAs($this->repartidor->user)
            ->post(route('repartidor.actualizar', Entrega::sole()), ['estado' => 'entregado'])
            ->assertSessionHasErrors('metodo');
    }

    public function test_no_se_pudo_entregar_vuelve_a_confirmado_con_el_motivo(): void
    {
        $pedido = $this->enCamino();
        $totalFinal = $pedido->total_final;

        $this->actingAs($this->repartidor->user)
            ->post(route('repartidor.actualizar', Entrega::sole()), ['estado' => 'fallido'])
            ->assertSessionHasErrors('observaciones');

        $this->actingAs($this->repartidor->user)
            ->post(route('repartidor.actualizar', Entrega::sole()), ['estado' => 'fallido', 'observaciones' => 'Nadie abrió'])
            ->assertRedirect(route('repartidor.index'));

        $pedido->refresh();
        $this->assertSame('confirmado', $pedido->estado);
        $this->assertNull($pedido->repartidor_id);
        $this->assertSame($totalFinal, $pedido->total_final, 'El peso real se conserva');
        $this->assertStringContainsString('Nadie abrió', $pedido->pasos->last()->motivo);
        $this->assertTrue(app(PasosPedidoService::class)->volvioSinEntregar($pedido));

        // Al redespachar no se vuelve a pedir el peso real.
        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertOk()->assertSee('Peso real ya anotado')->assertDontSee('Peso real (nunca más de lo pedido)');
        $this->actingAs($this->admin())
            ->post(route('pedidos.despachar', $pedido), ['repartidor_id' => $this->repartidor->id])
            ->assertSessionHasNoErrors();
        $this->assertSame('en_camino', $pedido->fresh()->estado);
        $this->assertSame($totalFinal, $pedido->fresh()->total_final);
    }

    public function test_el_coordinador_tambien_puede_cerrar_la_entrega_por_los_mismos_pasos(): void
    {
        $pedido = $this->enCamino();

        $this->actingAs($this->admin())
            ->post(route('entregas.actualizar-estado', Entrega::sole()), ['estado' => 'entregado'])
            ->assertSessionHasNoErrors();

        $this->assertSame('pagado', $pedido->fresh()->estado_pago);
        $this->assertSame('efectivo', $pedido->pagos()->sole()->metodo);
    }
}
