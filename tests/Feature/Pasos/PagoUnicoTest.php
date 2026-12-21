<?php

namespace Tests\Feature\Pasos;

use App\Models\Entrega;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Services\MensajesPedido;
use App\Services\PasosPedidoService;

/**
 * Spec 004 · prueba de sebastian (2026-12-21): si el coordinador ya confirmó el pago
 * (el cliente le transfirió), el repartidor no vuelve a cobrar y no queda pago doble.
 */
class PagoUnicoTest extends PasosTestCase
{
    private Repartidor $repartidor;

    private function confirmado(): Pedido
    {
        $pedido = $this->pedidoDeMarta();
        app(PasosPedidoService::class)->confirmar($pedido, $this->admin());
        $this->repartidor = $this->repartidorConUsuario();

        return $pedido->fresh('items');
    }

    /** @param  array<string,int>  $reales  forma => valor */
    private function despachar(Pedido $pedido, int $gramosTomate = 1000): void
    {
        $libra = $pedido->items->firstWhere('forma', 'libra');
        $unidad = $pedido->items->firstWhere('forma', 'unidad');
        app(PasosPedidoService::class)->despachar($pedido, $this->admin(), [$libra->id => $gramosTomate, $unidad->id => 3], $this->repartidor->id);
    }

    private function pagaElCoordinador(Pedido $pedido, int $monto): void
    {
        $this->actingAs($this->admin())->post(route('pagos.store'), [
            'pedido_id' => $pedido->id, 'metodo' => 'transferencia', 'monto' => $monto,
        ]);
    }

    public function test_pago_confirmado_antes_el_repartidor_solo_entrega(): void
    {
        $pedido = $this->confirmado();
        $this->pagaElCoordinador($pedido, $pedido->total);
        $this->despachar($pedido);
        $entrega = Entrega::sole();

        $this->actingAs($this->repartidor->user)->get(route('repartidor.entrega', $entrega))
            ->assertOk()
            ->assertSee('Pago ya confirmado por el coordinador')
            ->assertSee('Entregado (ya pagado)')
            ->assertDontSee('¿Cómo te pagó?');

        // Sin método de pago: igual se entrega.
        $this->actingAs($this->repartidor->user)
            ->post(route('repartidor.actualizar', $entrega), ['estado' => 'entregado'])
            ->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame('entregado', $pedido->estado);
        $this->assertSame(1, $pedido->pagos()->count(), 'Un solo pago');
        $this->assertSame($pedido->total, $pedido->pagado);
        $this->assertSame('Entregado · el pago ya estaba confirmado', $pedido->pasos->last()->motivo);
    }

    public function test_el_coordinador_no_puede_registrar_un_segundo_pago(): void
    {
        $pedido = $this->confirmado();
        $this->pagaElCoordinador($pedido, $pedido->total);
        $this->pagaElCoordinador($pedido, $pedido->total);

        $this->assertSame(1, $pedido->pagos()->count());
        $this->assertSame('pagado', $pedido->fresh()->estado_pago);
    }

    public function test_un_abono_parcial_deja_cobrar_solo_el_saldo(): void
    {
        $pedido = $this->confirmado();
        $this->pagaElCoordinador($pedido, 5000);
        $this->despachar($pedido);

        $saldo = $pedido->fresh()->saldo;
        $this->assertSame($pedido->total - 5000, $saldo);

        $this->actingAs($this->repartidor->user)
            ->post(route('repartidor.actualizar', Entrega::sole()), ['estado' => 'entregado', 'metodo' => 'efectivo'])
            ->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame($pedido->total, $pedido->pagado);
        $this->assertSame($saldo, (int) $pedido->pagos()->latest('id')->first()->monto);
    }

    public function test_si_pago_el_estimado_y_bajo_el_peso_se_avisa_la_devolucion(): void
    {
        $pedido = $this->confirmado();
        $this->pagaElCoordinador($pedido, $pedido->total);
        $this->despachar($pedido, 900); // 1,8 lb → $500 menos

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertOk()->assertSee('pagó $500 de más');
        $this->assertStringContainsString('te devolvemos $500', urldecode(
            app(MensajesPedido::class)->link($pedido->fresh(), app(MensajesPedido::class)->enCamino($pedido->fresh()))
        ));
    }
}
