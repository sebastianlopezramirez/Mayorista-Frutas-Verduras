<?php

namespace Tests\Feature\Tienda;

use App\Models\Pedido;
use Carbon\Carbon;

/**
 * Spec 002 · RF-12b y RF-21: "Olvidé hacer mi pedido".
 */
class PedirOlvideTest extends TiendaTestCase
{
    private function domingo(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-27 10:00', 'America/Bogota'));
    }

    public function test_el_domingo_avisa_y_ofrece_olvide(): void
    {
        $this->domingo();
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->get(route('tienda.entrega'))
            ->assertOk()
            ->assertSee('Recibimos pedidos de lunes a sábado')
            ->assertSee('Olvidé hacer mi pedido');
    }

    public function test_olvide_crea_un_pedido_fuera_de_plazo_para_hoy(): void
    {
        $this->domingo();
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->post(route('tienda.olvide'))->assertRedirect(route('tienda.entrega'));
        $this->get(route('tienda.entrega'))->assertSee('type="date"', false);

        $this->entrega(['fecha' => '2026-12-27'])->assertSessionHasNoErrors()->assertRedirect(route('tienda.resumen'));
        $this->post(route('tienda.confirmar'));

        $pedido = Pedido::sole();
        $this->assertTrue($pedido->fuera_de_plazo);
        $this->assertSame('pendiente', $pedido->estado);
        $this->get(route('tienda.recibido', $pedido->numero))
            ->assertSee('Te confirmamos por WhatsApp si podemos entregarlo o te proponemos otra fecha');
    }

    public function test_olvide_no_acepta_fechas_pasadas(): void
    {
        $this->domingo();
        $this->entrarComoMarta();
        $this->carritoBasico();
        $this->post(route('tienda.olvide'));

        $this->entrega(['fecha' => '2026-12-26'])->assertSessionHasErrors('fecha');
    }

    public function test_entre_semana_tambien_se_puede_usar_olvide(): void
    {
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->get(route('tienda.entrega'))->assertSee('Olvidé hacer mi pedido');
    }
}
