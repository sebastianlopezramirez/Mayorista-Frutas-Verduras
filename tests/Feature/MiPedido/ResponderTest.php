<?php

namespace Tests\Feature\MiPedido;

use App\Services\PasosPedidoService;
use Carbon\Carbon;

/** Spec 005 · RF-9 a RF-14: el cliente responde desde la app y queda registro. */
class ResponderTest extends MiPedidoTestCase
{
    public function test_ve_la_fecha_propuesta_con_los_dos_botones(): void
    {
        $pedido = $this->conFechaPropuesta();

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertSee('Te proponemos otra fecha')
            ->assertSee('jueves 24/12')
            ->assertSee('Me sirve')
            ->assertSee('Prefiero otra fecha');
    }

    public function test_me_sirve_confirma_solo_con_la_fecha_propuesta(): void
    {
        $pedido = $this->conFechaPropuesta();

        $this->post(route('mipedido.me-sirve', $pedido->codigo_cliente))
            ->assertRedirect(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame('confirmado', $pedido->estado);
        $this->assertSame('2026-12-24', $pedido->fecha_programada->toDateString());
        $this->assertFalse($pedido->fecha_propuesta);
        $this->assertSame('El cliente aceptó la fecha propuesta', $pedido->aviso_cliente);
        $ultimo = $pedido->pasos()->get()->last();
        $this->assertSame('cliente', $ultimo->autor);
        $this->assertNull($ultimo->user_id);
    }

    public function test_me_sirve_sin_fecha_propuesta_no_hace_nada(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->post(route('mipedido.me-sirve', $pedido->codigo_cliente))->assertSessionHasErrors('estado');
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_prefiero_otra_fecha_la_cambia_y_el_coordinador_decide_otra_vez(): void
    {
        $pedido = $this->conFechaPropuesta();

        $this->post(route('mipedido.otra-fecha', $pedido->codigo_cliente), ['fecha' => '2026-12-26', 'franja' => '14:00-18:00'])
            ->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertSame('2026-12-26', $pedido->fecha_programada->toDateString());
        $this->assertSame('14:00-18:00', $pedido->franja);
        $this->assertFalse($pedido->fecha_propuesta);
        $this->assertSame('El cliente pidió otra fecha', $pedido->aviso_cliente);
        $this->assertSame('cliente', $pedido->pasos()->get()->last()->autor);

        // El coordinador vuelve a proponer y el cliente acepta.
        app(PasosPedidoService::class)->proponerFecha($pedido, $this->admin(), '2026-12-27', '08:00-12:00');
        $this->post(route('mipedido.me-sirve', $pedido->codigo_cliente))->assertSessionHasNoErrors();
        $this->assertSame('confirmado', $pedido->fresh()->estado);
    }

    public function test_otra_fecha_solo_del_ciclo(): void
    {
        $pedido = $this->conFechaPropuesta();

        // Martes: no se entrega.
        $this->post(route('mipedido.otra-fecha', $pedido->codigo_cliente), ['fecha' => '2026-12-22', 'franja' => '08:00-12:00'])
            ->assertSessionHasErrors('fecha');
        $this->assertSame('2026-12-24', $pedido->fresh()->fecha_programada->toDateString());
    }

    public function test_no_ofrece_ni_acepta_un_dia_donde_ya_tiene_pedido(): void
    {
        $this->pedidoDeMarta(false, '2026-12-23');
        $pedido = $this->conFechaPropuesta();

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertDontSee('value="2026-12-23"', false)
            ->assertSee('value="2026-12-26"', false);
        $this->post(route('mipedido.otra-fecha', $pedido->codigo_cliente), ['fecha' => '2026-12-23', 'franja' => '08:00-12:00'])
            ->assertSessionHasErrors('fecha');
    }

    public function test_cancela_hasta_el_dia_anterior_con_motivo(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->post(route('mipedido.cancelar', $pedido->codigo_cliente), ['motivo' => 'Ya no lo necesito'])
            ->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame('cancelado', $pedido->estado);
        $this->assertSame('Cancelado por el cliente: Ya no lo necesito', $pedido->motivo_cancelacion);
        $this->assertSame('El cliente canceló el pedido', $pedido->aviso_cliente);
        $this->assertSame('cliente', $pedido->pasos()->get()->last()->autor);
    }

    public function test_el_mismo_dia_de_la_entrega_ya_no_cancela(): void
    {
        $pedido = $this->pedidoDeMarta();
        Carbon::setTestNow(Carbon::parse('2026-12-23 07:00', 'America/Bogota'));

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertDontSee('Sí, cancelar mi pedido')
            ->assertSee('Para cambios escríbenos por WhatsApp');
        $this->post(route('mipedido.cancelar', $pedido->codigo_cliente))->assertSessionHasErrors('estado');
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_repetir_este_pedido_carga_el_carrito(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->get(route('mipedido.repetir', $pedido->codigo_cliente))
            ->assertRedirect(route('tienda.catalogo'));

        $this->assertSame($this->marta->id, session('tienda.cliente_id'));
        $this->assertCount(2, session('tienda.carrito'));
    }

    public function test_cancelar_desde_pedir_tambien_queda_en_la_linea_de_tiempo(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->post(route('tienda.cancelar.guardar'), ['celular' => '3001234567', 'numero' => $pedido->numero])
            ->assertSessionHas('success');

        $pedido->refresh();
        $this->assertSame('cancelado', $pedido->estado);
        $this->assertSame('cliente', $pedido->pasos()->get()->last()->autor);
    }
}
