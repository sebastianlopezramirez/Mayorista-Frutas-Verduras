<?php

namespace Tests\Feature\Pasos;

use App\Services\PasosPedidoService;
use Illuminate\Validation\ValidationException;

/**
 * Spec 004 · RF-1 y RF-2: solo los saltos del camino corto, y cada uno queda en la línea de tiempo.
 */
class PasosPermitidosTest extends PasosTestCase
{
    public function test_el_camino_corto_completo_queda_en_la_linea_de_tiempo(): void
    {
        $pedido = $this->pedidoDeMarta();
        $pasos = app(PasosPedidoService::class);

        $pasos->cambiar($pedido, 'confirmado', $this->admin());
        $pasos->cambiar($pedido, 'en_camino', $this->admin());
        $pasos->cambiar($pedido, 'entregado', $this->admin());

        $this->assertSame('entregado', $pedido->fresh()->estado);
        $this->assertSame(
            [['pendiente', 'confirmado'], ['confirmado', 'en_camino'], ['en_camino', 'entregado']],
            $pedido->pasos()->get()->map(fn ($p) => [$p->de, $p->a])->all()
        );
        $this->assertSame($this->admin()->id, $pedido->pasos()->first()->user_id);
    }

    public function test_no_se_puede_saltar_de_pendiente_a_entregado(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->expectException(ValidationException::class);
        app(PasosPedidoService::class)->cambiar($pedido, 'entregado', $this->admin());
    }

    public function test_no_se_vuelve_atras_ni_se_cancela_lo_que_va_en_camino(): void
    {
        $pedido = $this->pedidoDeMarta();
        $pasos = app(PasosPedidoService::class);
        $pasos->cambiar($pedido, 'confirmado', $this->admin());

        $this->assertFalse($pasos->puede($pedido, 'pendiente'));
        $pasos->cambiar($pedido, 'en_camino', $this->admin());
        $this->assertFalse($pasos->puede($pedido, 'cancelado'));
        $this->assertTrue($pasos->puede($pedido, 'confirmado'), 'Solo "No se pudo entregar" vuelve a Confirmado');
        $this->assertSame(0, $pedido->pasos()->where('a', 'pendiente')->count());
    }

    public function test_un_pedido_viejo_en_preparacion_cuenta_como_confirmado(): void
    {
        $pedido = $this->pedidoDeMarta();
        $pedido->update(['estado' => 'listo']);

        $this->assertTrue(app(PasosPedidoService::class)->puede($pedido, 'en_camino'));
    }

    public function test_el_atajo_del_admin_solo_cancela_y_guarda_el_motivo(): void
    {
        $pedido = $this->pedidoDeMarta();

        $this->actingAs($this->admin())
            ->postJson(route('pedidos.cambiar-estado', $pedido), ['estado' => 'entregado'])
            ->assertStatus(422);
        $this->assertSame('pendiente', $pedido->fresh()->estado);

        $this->actingAs($this->admin())
            ->post(route('pedidos.cambiar-estado', $pedido), ['estado' => 'cancelado', 'motivo' => 'Cliente de viaje'])
            ->assertRedirect();

        $pedido->refresh();
        $this->assertSame('cancelado', $pedido->estado);
        $this->assertSame('Cliente de viaje', $pedido->motivo_cancelacion);
        $this->assertSame('Cliente de viaje', $pedido->pasos()->first()->motivo);
    }

    public function test_el_detalle_muestra_los_pasos_y_la_linea_de_tiempo(): void
    {
        $pedido = $this->pedidoDeMarta();
        app(PasosPedidoService::class)->cambiar($pedido, 'confirmado', $this->admin());

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Pasos del pedido')
            ->assertSee('Línea de tiempo')
            ->assertSee('Pedido creado (desde el celular)')
            ->assertSee('Cancelar pedido')
            ->assertDontSee('Cambiar Estado');
    }
}
