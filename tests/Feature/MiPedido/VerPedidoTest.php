<?php

namespace Tests\Feature\MiPedido;

use App\Services\PasosPedidoService;

/** Spec 005 · RF-6 a RF-8: qué ve el cliente. */
class VerPedidoTest extends MiPedidoTestCase
{
    public function test_ve_pasos_productos_total_estimado_y_pago(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertOk()
            ->assertSee('id="pasos-cliente"', false)
            ->assertSee('Tomate de prueba')
            ->assertSee('Total estimado')
            ->assertSee('Falta')
            ->assertSee('Hiciste el pedido');
    }

    public function test_despues_de_despachar_ve_el_peso_real_y_el_total_final(): void
    {
        $pedido = $this->pedidoDeMarta();
        $pasos = app(PasosPedidoService::class);
        $pasos->confirmar($pedido, $this->admin());
        $pedido->load('items');
        $libra = $pedido->items->firstWhere('forma', 'libra');
        $unidad = $pedido->items->firstWhere('forma', 'unidad');
        $pasos->despachar($pedido, $this->admin(), [$libra->id => 900, $unidad->id => 3], $this->repartidorConUsuario()->id);

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertSee('Total final')
            ->assertSee('Peso real: 1,8 lb')
            ->assertSee('menos que el estimado');
    }

    public function test_la_linea_de_tiempo_no_muestra_usuarios_internos(): void
    {
        $admin = $this->admin();
        $admin->update(['name' => 'Coordinador Secreto']);
        $pedido = $this->pedidoDeMarta();
        app(PasosPedidoService::class)->confirmar($pedido, $admin);

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertSee('Confirmado')
            ->assertDontSee('Coordinador Secreto');
    }

    public function test_un_pedido_cancelado_se_ve_sin_botones_de_respuesta(): void
    {
        $pedido = $this->conFechaPropuesta();
        app(PasosPedidoService::class)->rechazar($pedido, $this->admin(), 'No hay mercancía');

        $this->get(route('mipedido.ver', $pedido->codigo_cliente))
            ->assertSee('Pedido cancelado')
            ->assertSee('No hay mercancía')
            ->assertDontSee('Me sirve')
            ->assertDontSee('Sí, cancelar mi pedido');
    }
}
