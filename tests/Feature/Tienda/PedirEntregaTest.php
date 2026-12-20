<?php

namespace Tests\Feature\Tienda;

/**
 * Spec 002 · RF-12, RF-13, RF-14 y RF-19: fecha, franja, datos de entrega, pago y frecuencia.
 */
class PedirEntregaTest extends TiendaTestCase
{
    public function test_ofrece_solo_fechas_y_franjas_validas(): void
    {
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->get(route('tienda.entrega'))
            ->assertOk()
            ->assertSee('value="2026-12-23"', false)
            ->assertSee('value="2026-12-28"', false)
            ->assertDontSee('value="2026-12-22"', false)
            ->assertSee('08:00-12:00')
            ->assertSee('name="quien_recibe"', false)
            ->assertSee('name="donde_dejar"', false)
            ->assertSee('Efectivo al recibir')
            ->assertSee('Transferencia al recibir')
            ->assertDontSee('Wompi');
    }

    public function test_el_servidor_rechaza_fecha_franja_o_pago_invalidos(): void
    {
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->entrega(['fecha' => '2026-12-22'])->assertSessionHasErrors('fecha');
        $this->entrega(['fecha' => '2026-12-29'])->assertSessionHasErrors('fecha');
        $this->entrega(['franja' => '06:00-08:00'])->assertSessionHasErrors('franja');
        $this->entrega(['tipo_pago' => 'wompi'])->assertSessionHasErrors('tipo_pago');
        $this->entrega(['frecuencia' => 'diaria'])->assertSessionHasErrors('frecuencia');
    }

    public function test_guarda_la_entrega_y_sigue_al_resumen(): void
    {
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->entrega()->assertSessionHasNoErrors()->assertRedirect(route('tienda.resumen'));
        $this->assertSame('Portería', session('tienda.entrega.donde_dejar'));
    }

    public function test_muestra_la_frecuencia_que_ya_eligio(): void
    {
        $this->marta->update(['frecuencia' => 'quincenal']);
        $this->entrarComoMarta();
        $this->carritoBasico();

        $this->get(route('tienda.entrega'))->assertSee('value="quincenal" selected', false);
    }

    public function test_sin_carrito_vuelve_al_catalogo(): void
    {
        $this->entrarComoMarta();

        $this->get(route('tienda.entrega'))->assertRedirect(route('tienda.catalogo'));
    }
}
