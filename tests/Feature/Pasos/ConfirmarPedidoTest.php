<?php

namespace Tests\Feature\Pasos;

/**
 * Spec 004 · RF-3 y RF-4: confirmar, con opción de cambiar fecha o franja, y WhatsApp listo.
 * Hoy es lunes 2026-12-21: fechas del ciclo = mié 23 a lun 28.
 */
class ConfirmarPedidoTest extends PasosTestCase
{
    public function test_confirma_sin_cambios_y_deja_el_whatsapp_listo(): void
    {
        $pedido = $this->pedidoDeMarta();

        $respuesta = $this->actingAs($this->admin())->post(route('pedidos.confirmar', $pedido));

        $respuesta->assertRedirect(route('pedidos.show', $pedido))->assertSessionHas('success', 'Pedido confirmado.');
        $whatsapp = urldecode(session('whatsapp'));
        $this->assertStringStartsWith('https://wa.me/573001234567', session('whatsapp'));
        $this->assertStringContainsString($pedido->numero, $whatsapp);
        $this->assertStringContainsString('miércoles 23/12', $whatsapp);
        $this->assertStringContainsString('08:00-12:00', $whatsapp);
        $this->assertSame('confirmado', $pedido->fresh()->estado);
        $this->assertSame(1, $pedido->pasos()->count());
    }

    public function test_puede_cambiar_fecha_y_franja_a_otras_validas(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($this->admin())
            ->post(route('pedidos.confirmar', $pedido), ['fecha' => '2026-12-24', 'franja' => '14:00-18:00'])
            ->assertRedirect(route('pedidos.show', $pedido));

        $pedido->refresh();
        $this->assertSame('2026-12-24', $pedido->fecha_programada->toDateString());
        $this->assertSame('14:00-18:00', $pedido->franja);
        $this->assertStringContainsString('jueves 24/12', $pedido->pasos()->first()->motivo);
    }

    public function test_no_acepta_fechas_fuera_del_ciclo(): void
    {
        $pedido = $this->pedidoDeMarta();

        // Martes 22: no se entrega los martes y además está a 1 día.
        $this->actingAs($this->admin())
            ->post(route('pedidos.confirmar', $pedido), ['fecha' => '2026-12-22', 'franja' => '08:00-12:00'])
            ->assertSessionHasErrors('fecha');
        $this->assertSame('pendiente', $pedido->fresh()->estado);

        $this->actingAs($this->admin())
            ->post(route('pedidos.confirmar', $pedido), ['fecha' => '2026-12-23', 'franja' => '20:00-22:00'])
            ->assertSessionHasErrors('fecha');
    }

    public function test_no_deja_dos_pedidos_del_mismo_cliente_el_mismo_dia(): void
    {
        $this->pedidoDeMarta(false, '2026-12-24');
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($this->admin())
            ->post(route('pedidos.confirmar', $pedido), ['fecha' => '2026-12-24', 'franja' => '08:00-12:00'])
            ->assertSessionHasErrors('fecha');
    }

    public function test_el_detalle_ofrece_confirmar_y_el_boton_de_whatsapp(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertOk()->assertSee('Confirmar pedido')->assertSee('miércoles 23/12');

        $this->actingAs($this->admin())->followingRedirects()->post(route('pedidos.confirmar', $pedido))
            ->assertOk()->assertSee('Avisar al cliente por WhatsApp')->assertDontSee('Confirmar pedido');
    }
}
