<?php

namespace Tests\Feature\Tienda;

/**
 * Spec 002 · RF-6, RF-8 y RF-9: catálogo móvil por libra o por unidad.
 */
class PedirCatalogoTest extends TiendaTestCase
{
    public function test_muestra_productos_por_categoria_con_sus_precios(): void
    {
        $this->entrarComoMarta();
        $this->pina->update(['activo' => false]);

        $this->get(route('tienda.catalogo'))
            ->assertOk()
            ->assertSee('Verduras')
            ->assertSee('Tomate de prueba')
            ->assertSee('$2.900/lb')
            ->assertSee('$600/und')
            ->assertDontSee('Piña de prueba');
    }

    public function test_solo_ofrece_unidad_si_hay_precio_por_unidad(): void
    {
        $this->entrarComoMarta();

        $html = $this->get(route('tienda.catalogo'))->getContent();
        $this->assertStringContainsString('name="items['.$this->tomate->id.'][forma]"', $html);
        $this->assertStringNotContainsString('name="items['.$this->pina->id.'][forma]"', $html);
    }

    public function test_guarda_el_carrito_y_sigue_a_la_entrega(): void
    {
        $this->entrarComoMarta();

        $this->carritoConUnidades()->assertSessionHasNoErrors()->assertRedirect(route('tienda.entrega'));
        $this->assertSame([
            ['producto_id' => $this->tomate->id, 'forma' => 'unidad', 'cantidad' => 3],
            ['producto_id' => $this->pina->id, 'forma' => 'libra', 'cantidad' => 2],
        ], session('tienda.carrito'));
    }

    public function test_rechaza_cantidades_malas_y_carrito_vacio(): void
    {
        $this->entrarComoMarta();

        foreach ([-1, 1.5, 'dos'] as $mala) {
            $this->post(route('tienda.carrito'), ['items' => [$this->tomate->id => ['cantidad' => $mala, 'forma' => 'libra']]])
                ->assertSessionHasErrors();
        }
        $this->post(route('tienda.carrito'), ['items' => [$this->tomate->id => ['cantidad' => 0, 'forma' => 'libra']]])
            ->assertSessionHasErrors('items');
    }

    public function test_no_acepta_unidad_en_un_producto_sin_precio_por_unidad(): void
    {
        $this->entrarComoMarta();

        $this->post(route('tienda.carrito'), ['items' => [$this->pina->id => ['cantidad' => 1, 'forma' => 'unidad']]])
            ->assertSessionHasErrors('items');
    }
}
