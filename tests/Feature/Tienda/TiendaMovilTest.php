<?php

namespace Tests\Feature\Tienda;

/**
 * Spec 002 · RNF-2 (celular de 360 px, sin desplazamiento horizontal) y RNF-4 (sin proveedores).
 */
class TiendaMovilTest extends TiendaTestCase
{
    public function test_las_pantallas_del_cliente_estan_hechas_para_celular(): void
    {
        $this->entrarComoMarta();
        $this->carritoBasico();
        $this->entrega();

        foreach (['tienda.inicio', 'tienda.catalogo', 'tienda.entrega', 'tienda.resumen', 'tienda.cancelar'] as $ruta) {
            $html = $this->get(route($ruta))->assertOk()->getContent();
            $this->assertStringContainsString('name="viewport" content="width=device-width, initial-scale=1.0"', $html, $ruta);
            $this->assertStringContainsString('overflow-x: hidden', $html, $ruta);
            // Ningún ancho fijo mayor que la pantalla más pequeña (360 px).
            preg_match_all('/(?<![-\w])width:\s*(\d+)px/', $html, $anchos);
            foreach ($anchos[1] as $ancho) {
                $this->assertLessThanOrEqual(360, (int) $ancho, "$ruta tiene un ancho fijo de {$ancho}px");
            }
        }
    }

    public function test_ninguna_pantalla_del_cliente_nombra_proveedores(): void
    {
        foreach (glob(resource_path('views/tienda/*.blade.php')) as $vista) {
            $this->assertDoesNotMatchRegularExpression('/proveedor/i', file_get_contents($vista), basename($vista));
        }
        $this->assertDoesNotMatchRegularExpression('/proveedor/i', file_get_contents(resource_path('views/layouts/tienda.blade.php')));
    }
}
