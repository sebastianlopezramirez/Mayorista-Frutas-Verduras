<?php

namespace Tests\Unit;

use App\Models\PedidoItem;
use App\Services\PesoRealService;
use App\Services\PrecioService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Spec 004 · RF-9: cero tolerancia. Ejemplos del plan.
 */
class PesoRealServiceTest extends TestCase
{
    private function servicio(): PesoRealService
    {
        return new PesoRealService(new PrecioService);
    }

    private function tomatePorLibra(): PedidoItem
    {
        // 2 lb de tomate a $2.900/lb = 1.000 g, $5.800.
        return new PedidoItem(['nombre_producto' => 'Tomate', 'forma' => 'libra', 'precio_unitario' => 2900, 'cantidad' => 2, 'gramos' => 1000, 'subtotal' => 5800]);
    }

    private function pinasPorUnidad(): PedidoItem
    {
        return new PedidoItem(['nombre_producto' => 'Piña', 'forma' => 'unidad', 'precio_unitario' => 2500, 'cantidad' => 3, 'gramos' => null, 'subtotal' => 7500]);
    }

    public function test_menos_peso_cobra_solo_lo_real_con_techo_a_la_centena(): void
    {
        // 900 g → 5.800 × 0,9 = 5.220 → 5.300
        $this->assertSame(5300, $this->servicio()->subtotalReal($this->tomatePorLibra(), 900));
    }

    public function test_el_peso_exacto_cobra_lo_pedido(): void
    {
        $this->assertSame(5800, $this->servicio()->subtotalReal($this->tomatePorLibra(), 1000));
    }

    public function test_el_redondeo_nunca_pasa_del_subtotal_pedido(): void
    {
        // 999 g → 5.794,2 → techo 5.795 → centena 5.800 = tope
        $this->assertSame(5800, $this->servicio()->subtotalReal($this->tomatePorLibra(), 999));
    }

    public function test_mas_peso_que_lo_pedido_no_se_acepta(): void
    {
        $this->expectException(ValidationException::class);
        $this->servicio()->subtotalReal($this->tomatePorLibra(), 1001);
    }

    public function test_por_unidad_se_cobran_las_unidades_reales(): void
    {
        $this->assertSame(5000, $this->servicio()->subtotalReal($this->pinasPorUnidad(), 2));
        $this->assertSame(0, $this->servicio()->subtotalReal($this->pinasPorUnidad(), 0));
    }

    public function test_mas_unidades_que_las_pedidas_no_se_aceptan(): void
    {
        $this->expectException(ValidationException::class);
        $this->servicio()->subtotalReal($this->pinasPorUnidad(), 4);
    }
}
