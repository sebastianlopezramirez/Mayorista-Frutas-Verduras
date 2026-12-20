<?php

namespace Tests\Feature\Tienda;

use App\Models\Pedido;
use App\Services\PedidoClienteService;

/**
 * Spec 002 · RF-17: "Repetir mi último pedido" con los precios de hoy.
 */
class PedirRepetirTest extends TiendaTestCase
{
    private function pedidoAnterior(string $fecha = '2026-12-18', string $estado = 'entregado'): Pedido
    {
        $pedido = app(PedidoClienteService::class)->confirmar($this->marta, [
            ['producto_id' => $this->tomate->id, 'forma' => 'unidad', 'cantidad' => 3],
            ['producto_id' => $this->pina->id, 'forma' => 'libra', 'cantidad' => 2],
        ], ['fecha' => $fecha, 'franja' => '08:00-12:00', 'tipo_pago' => 'efectivo'], $this->marta->direccion);
        $pedido->update(['estado' => $estado]);

        return $pedido;
    }

    public function test_el_catalogo_ofrece_repetir_solo_si_tiene_pedidos(): void
    {
        $this->entrarComoMarta();
        $this->get(route('tienda.catalogo'))->assertDontSee('Repetir mi último pedido');

        $this->pedidoAnterior();
        $this->get(route('tienda.catalogo'))->assertSee('Repetir mi último pedido');
    }

    public function test_carga_el_ultimo_pedido_para_editarlo(): void
    {
        $this->pedidoAnterior();
        $this->entrarComoMarta();

        $this->get(route('tienda.repetir'))->assertRedirect(route('tienda.catalogo'));
        $this->assertSame([
            ['producto_id' => $this->tomate->id, 'forma' => 'unidad', 'cantidad' => 3],
            ['producto_id' => $this->pina->id, 'forma' => 'libra', 'cantidad' => 2],
        ], session('tienda.carrito'));

        $this->get(route('tienda.catalogo'))->assertSee('name="items['.$this->tomate->id.'][cantidad]"', false)->assertSee('value="3"', false);
    }

    public function test_quita_lo_inactivo_y_pasa_a_libra_si_ya_no_hay_precio_por_unidad(): void
    {
        $this->pedidoAnterior();
        $this->pina->update(['activo' => false]);
        $this->tomate->update(['precio_unidad' => null]);
        $this->entrarComoMarta();

        $this->get(route('tienda.repetir'))->assertSessionHas('aviso');
        $this->assertSame([['producto_id' => $this->tomate->id, 'forma' => 'libra', 'cantidad' => 3]], session('tienda.carrito'));
    }

    public function test_no_usa_pedidos_cancelados(): void
    {
        $this->pedidoAnterior('2026-12-18', 'cancelado');
        $this->entrarComoMarta();

        $this->get(route('tienda.repetir'))->assertSessionHas('aviso');
        $this->assertNull(session('tienda.carrito'));
    }
}
