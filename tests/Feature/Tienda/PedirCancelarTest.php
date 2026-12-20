<?php

namespace Tests\Feature\Tienda;

use App\Models\Pedido;
use App\Services\PedidoClienteService;

/**
 * Spec 002 · RF-18: el cliente cancela con su celular y el número, hasta las 11:59 p. m. del día anterior.
 */
class PedirCancelarTest extends TiendaTestCase
{
    private function pedido(string $fecha): Pedido
    {
        return app(PedidoClienteService::class)->confirmar($this->marta, [
            ['producto_id' => $this->tomate->id, 'forma' => 'libra', 'cantidad' => 2],
        ], ['fecha' => $fecha, 'franja' => '08:00-12:00', 'tipo_pago' => 'efectivo'], $this->marta->direccion);
    }

    public function test_la_pantalla_pide_celular_y_numero(): void
    {
        $this->get(route('tienda.cancelar'))->assertOk()->assertSee('name="celular"', false)->assertSee('name="numero"', false);
    }

    public function test_cancela_a_tiempo(): void
    {
        $pedido = $this->pedido('2026-12-23');

        $this->post(route('tienda.cancelar.guardar'), ['celular' => '300 123 4567', 'numero' => $pedido->numero])
            ->assertSessionHas('success');
        $this->assertSame('cancelado', $pedido->fresh()->estado);
        $this->assertSame('Cancelado por el cliente', $pedido->fresh()->motivo_cancelacion);
    }

    public function test_el_mismo_dia_ya_no_se_cancela(): void
    {
        $pedido = $this->pedido('2026-12-21');

        $this->post(route('tienda.cancelar.guardar'), ['celular' => '3001234567', 'numero' => $pedido->numero])
            ->assertSessionHas('aviso', 'Para cambios escríbenos por WhatsApp.');
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_con_otro_celular_no_se_cancela_ni_se_revela_nada(): void
    {
        $pedido = $this->pedido('2026-12-23');

        $this->post(route('tienda.cancelar.guardar'), ['celular' => '3109876543', 'numero' => $pedido->numero])
            ->assertSessionHasErrors('numero');
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }
}
