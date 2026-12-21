<?php

namespace Tests\Feature\Pasos;

/**
 * Spec 004 · RF-5, RF-6 y RF-7: responder "Olvidé hacer mi pedido".
 */
class OlvideRespuestaTest extends PasosTestCase
{
    public function test_muestra_los_tres_botones_solo_en_los_fuera_de_plazo(): void
    {
        $olvide = $this->pedidoDeMarta(true, '2026-12-21');

        $this->actingAs($this->admin())->get(route('pedidos.show', $olvide))
            ->assertOk()->assertSee('Aceptar esa fecha')->assertSee('Proponer otra fecha')->assertSee('Rechazar')
            ->assertDontSee('Confirmar pedido');

        $normal = $this->pedidoDeMarta(false, '2026-12-23');
        $this->actingAs($this->admin())->get(route('pedidos.show', $normal))
            ->assertOk()->assertDontSee('Aceptar esa fecha');
    }

    public function test_aceptar_confirma_con_la_fecha_que_pidio_aunque_sea_hoy(): void
    {
        $pedido = $this->pedidoDeMarta(true, '2026-12-21');

        $this->actingAs($this->admin())->post(route('pedidos.aceptar-olvide', $pedido))
            ->assertRedirect(route('pedidos.show', $pedido))->assertSessionHas('whatsapp');

        $pedido->refresh();
        $this->assertSame('confirmado', $pedido->estado);
        $this->assertSame('2026-12-21', $pedido->fecha_programada->toDateString());
    }

    public function test_proponer_otra_fecha_la_cambia_y_sigue_pendiente(): void
    {
        $pedido = $this->pedidoDeMarta(true, '2026-12-21');

        $this->actingAs($this->admin())
            ->post(route('pedidos.proponer-fecha', $pedido), ['fecha' => '2026-12-23', 'franja' => '14:00-18:00'])
            ->assertRedirect(route('pedidos.show', $pedido));

        $mensaje = urldecode(session('whatsapp'));
        $this->assertStringContainsString('lunes 21/12', $mensaje);
        $this->assertStringContainsString('miércoles 23/12', $mensaje);
        $this->assertStringContainsString('¿Te sirve?', $mensaje);

        $pedido->refresh();
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertTrue($pedido->fecha_propuesta);
        $this->assertSame('2026-12-23', $pedido->fecha_programada->toDateString());

        // Cuando el cliente acepta, se confirma normal.
        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertSee('Fecha propuesta al cliente')->assertSee('Confirmar pedido');
        $this->actingAs($this->admin())->post(route('pedidos.confirmar', $pedido));
        $this->assertSame('confirmado', $pedido->fresh()->estado);
        $this->assertFalse($pedido->fresh()->fecha_propuesta);
    }

    public function test_proponer_solo_acepta_fechas_del_ciclo(): void
    {
        $pedido = $this->pedidoDeMarta(true, '2026-12-21');

        $this->actingAs($this->admin())
            ->post(route('pedidos.proponer-fecha', $pedido), ['fecha' => '2026-12-22', 'franja' => '08:00-12:00'])
            ->assertSessionHasErrors('fecha');
        $this->assertFalse($pedido->fresh()->fecha_propuesta);
    }

    public function test_rechazar_exige_motivo_cancela_y_avisa(): void
    {
        $pedido = $this->pedidoDeMarta(true, '2026-12-21');

        $this->actingAs($this->admin())->post(route('pedidos.rechazar', $pedido), ['motivo' => ''])
            ->assertSessionHasErrors('motivo');

        $this->actingAs($this->admin())
            ->post(route('pedidos.rechazar', $pedido), ['motivo' => 'Hoy no hay quien lo lleve'])
            ->assertRedirect(route('pedidos.show', $pedido));

        $mensaje = urldecode(session('whatsapp'));
        $this->assertStringContainsString('Hoy no hay quien lo lleve', $mensaje);
        $this->assertStringContainsString('/pedir', $mensaje);

        $pedido->refresh();
        $this->assertSame('cancelado', $pedido->estado);
        $this->assertSame('Hoy no hay quien lo lleve', $pedido->motivo_cancelacion);
    }

    public function test_las_respuestas_de_olvide_no_sirven_para_pedidos_normales(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($this->admin())->post(route('pedidos.aceptar-olvide', $pedido))->assertSessionHasErrors('estado');
        $this->assertSame('pendiente', $pedido->fresh()->estado);
    }
}
