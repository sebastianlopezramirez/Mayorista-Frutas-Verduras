<?php

namespace Tests\Feature\MiPedido;

use App\Services\MensajesPedido;
use App\Services\PasosPedidoService;

/** Spec 005 · RF-5, RF-14 y RF-15: el coordinador ve las respuestas y los WhatsApp llevan el enlace. */
class AvisoCoordinadorTest extends MiPedidoTestCase
{
    public function test_la_respuesta_del_cliente_aparece_en_la_barra_la_lista_y_el_tablero(): void
    {
        $pedido = $this->conFechaPropuesta();
        $this->post(route('mipedido.me-sirve', $pedido->codigo_cliente));

        $this->actingAs($this->admin())->get(route('pedidos.index', ['aviso' => 1]))
            ->assertSee('id="avisos-cliente"', false)
            ->assertSee($pedido->numero)
            ->assertSee('El cliente aceptó la fecha propuesta');

        $this->actingAs($this->admin())->get(route('tablero'))
            ->assertSee('El cliente aceptó la fecha propuesta');
    }

    public function test_al_abrir_el_pedido_el_aviso_se_da_por_visto(): void
    {
        $pedido = $this->conFechaPropuesta();
        $this->post(route('mipedido.otra-fecha', $pedido->codigo_cliente), ['fecha' => '2026-12-26', 'franja' => '08:00-12:00']);

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertSee('id="aviso-cliente"', false)
            ->assertSee('por el cliente')
            ->assertSee('El cliente pidió otra fecha');

        $this->assertNull($pedido->fresh()->aviso_cliente);
        $this->actingAs($this->admin())->get(route('pedidos.index'))->assertDontSee('id="avisos-cliente"', false);
    }

    public function test_el_admin_ve_el_enlace_del_cliente(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertSee('id="enlace-cliente"', false)
            ->assertSee($pedido->link_cliente, false);
    }

    public function test_los_whatsapp_de_cada_paso_llevan_el_enlace(): void
    {
        $mensajes = app(MensajesPedido::class);
        $pedido = $this->pedidoDeMarta();
        $pasos = app(PasosPedidoService::class);
        $pasos->confirmar($pedido, $this->admin());

        $this->assertStringContainsString($pedido->link_cliente, $mensajes->confirmado($pedido));
        $this->assertStringContainsString($pedido->link_cliente, $mensajes->rechazado($pedido, 'Sin mercancía'));

        $pedido->load('items');
        $reales = $pedido->items->mapWithKeys(fn ($i) => [$i->id => $i->forma === 'unidad' ? $i->cantidad : $i->gramos])->all();
        $pasos->despachar($pedido, $this->admin(), $reales, $this->repartidorConUsuario()->id);
        $this->assertStringContainsString($pedido->link_cliente, $mensajes->enCamino($pedido->fresh()));

        $propuesto = $this->conFechaPropuesta();
        $texto = $mensajes->fechaPropuesta($propuesto, '2026-12-21');
        $this->assertStringContainsString('Respóndenos con un toque aquí: '.$propuesto->link_cliente, $texto);
    }
}
