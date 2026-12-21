<?php

namespace Tests\Feature\Pasos;

use App\Services\PasosPedidoService;

/**
 * Spec 004 · RF-17: filtros de la lista por paso, fecha de entrega, franja y "Fuera de plazo".
 */
class FiltrosPedidosTest extends PasosTestCase
{
    public function test_filtra_por_paso_fecha_de_entrega_franja_y_fuera_de_plazo(): void
    {
        $miercoles = $this->pedidoDeMarta(false, '2026-12-23');
        app(PasosPedidoService::class)->confirmar($miercoles, $this->admin(), '2026-12-23', '14:00-18:00');
        $olvide = $this->pedidoDeMarta(true, '2026-12-21');

        $ver = fn (array $filtros) => $this->actingAs($this->admin())->get(route('pedidos.index', $filtros))->assertOk();

        $ver(['estado' => 'confirmado'])->assertSee($miercoles->numero)->assertDontSee($olvide->numero);
        $ver(['entrega' => '2026-12-21'])->assertSee($olvide->numero)->assertDontSee($miercoles->numero);
        $ver(['franja' => '14:00-18:00'])->assertSee($miercoles->numero)->assertDontSee($olvide->numero);
        $ver(['fuera_de_plazo' => 1])->assertSee($olvide->numero)->assertDontSee($miercoles->numero);
    }

    public function test_confirmado_incluye_los_viejos_en_preparacion_y_listo(): void
    {
        $viejo = $this->pedidoDeMarta();
        $viejo->update(['estado' => 'listo']);

        $this->actingAs($this->admin())->get(route('pedidos.index', ['estado' => 'confirmado']))
            ->assertOk()->assertSee($viejo->numero);
    }
}
