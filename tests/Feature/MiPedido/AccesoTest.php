<?php

namespace Tests\Feature\MiPedido;

use App\Http\Controllers\Tienda\MiPedidoController;
use App\Models\Cliente;
use App\Models\Pedido;

/** Spec 005 · RF-1 a RF-4 y RF-16: se entra solo con el enlace secreto. */
class AccesoTest extends MiPedidoTestCase
{
    public function test_cada_pedido_nace_con_un_codigo_secreto_largo(): void
    {
        $a = $this->pedidoDeMarta();
        $b = $this->pedidoDeMarta(false, '2026-12-24');

        $this->assertSame(40, strlen($a->codigo_cliente));
        $this->assertNotSame($a->codigo_cliente, $b->codigo_cliente);
        $this->assertSame(route('mipedido.ver', $a->codigo_cliente), $a->link_cliente);
    }

    public function test_el_enlace_muestra_el_pedido_y_recuerda_al_cliente(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertOk()
            ->assertSee($pedido->numero)
            ->assertCookie(MiPedidoController::COOKIE, (string) $this->marta->id);
    }

    public function test_mis_pedidos_con_el_celular_recordado_lista_los_pedidos(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->withCookie(MiPedidoController::COOKIE, (string) $this->marta->id)
            ->get(route('mipedido.index'))
            ->assertOk()
            ->assertSee($pedido->numero)
            ->assertSee('En curso');
    }

    public function test_sin_enlace_no_muestra_nada(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->get(route('mipedido.index'))
            ->assertNotFound()
            ->assertSee('Abre el enlace que te enviamos por WhatsApp')
            ->assertDontSee($pedido->numero);
    }

    public function test_escribir_solo_el_celular_en_pedir_no_da_acceso(): void
    {
        $pedido = $this->pedidoDeMarta();
        $this->entrarComoMarta();

        $this->get(route('mipedido.index'))->assertNotFound()->assertDontSee($pedido->numero);
    }

    public function test_un_enlace_inventado_no_abre_nada(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->get(route('mipedido.ver', 'abc'))->assertNotFound()->assertDontSee($pedido->numero);
        $this->get(route('mipedido.ver', str_repeat('x', 40)))->assertNotFound()->assertDontSee($pedido->numero);
        $this->post(route('mipedido.cancelar', str_repeat('x', 40)))->assertNotFound();
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }

    public function test_al_terminar_un_pedido_en_pedir_queda_recordado_y_ofrece_ver_mi_pedido(): void
    {
        $this->entrarComoMarta();
        $this->carritoBasico();
        $this->entrega();
        $respuesta = $this->post(route('tienda.confirmar'));

        $pedido = Pedido::latest('id')->firstOrFail();
        $respuesta->assertCookie(MiPedidoController::COOKIE, (string) $this->marta->id);
        $this->get(route('tienda.recibido', $pedido->numero))
            ->assertSee('Ver mi pedido')
            ->assertSee(route('mipedido.ver', $pedido->codigo_cliente), false);
    }

    public function test_cada_cliente_solo_ve_sus_pedidos(): void
    {
        $deMarta = $this->pedidoDeMarta();
        $otro = Cliente::create(['nombre' => 'Pedro', 'telefono' => '3109998877', 'direccion' => 'Calle 1', 'tipo' => 'regular']);

        $this->withCookie(MiPedidoController::COOKIE, (string) $otro->id)
            ->get(route('mipedido.index'))
            ->assertOk()
            ->assertDontSee($deMarta->numero);
    }
}
