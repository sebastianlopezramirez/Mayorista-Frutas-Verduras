<?php

namespace Tests\Feature\MiPedido;

use App\Http\Controllers\Tienda\MiPedidoController;

/** Spec 005 · RNF-2: pantallas del cliente para celular de 360 px, sin nombrar proveedores. */
class MiPedidoMovilTest extends MiPedidoTestCase
{
    public function test_las_pantallas_de_mi_pedido_estan_hechas_para_celular(): void
    {
        $pedido = $this->conFechaPropuesta();

        $paginas = [
            'ver' => $this->get(route('mipedido.ver', $pedido->codigo_cliente))->getContent(),
            'lista' => $this->withCookie(MiPedidoController::COOKIE, (string) $this->marta->id)->get(route('mipedido.index'))->getContent(),
            'sin acceso' => $this->withoutCookie(MiPedidoController::COOKIE)->get(route('mipedido.ver', 'abc'))->getContent(),
        ];

        foreach ($paginas as $nombre => $html) {
            $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1.0"', $html, $nombre);
            $this->assertStringContainsString('overflow-x: hidden', $html, $nombre);
            preg_match_all('/(?<![-\w])width:\s*(\d+)px/', $html, $anchos);
            foreach ($anchos[1] as $ancho) {
                $this->assertLessThanOrEqual(360, (int) $ancho, "$nombre tiene un ancho fijo de {$ancho}px");
            }
            $this->assertDoesNotMatchRegularExpression('/proveedor/i', $html, $nombre);
        }
    }
}
