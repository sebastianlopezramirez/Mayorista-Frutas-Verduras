<?php

namespace Tests\Unit;

use App\Services\PrecioService;
use PHPUnit\Framework\TestCase;

/**
 * Spec 001 · RF-13 (redondeo hacia arriba a la centena) y RF-14 (total exacto).
 */
class PrecioServiceTest extends TestCase
{
    private PrecioService $precios;

    protected function setUp(): void
    {
        parent::setUp();
        $this->precios = new PrecioService;
    }

    public function test_redondea_hacia_arriba_a_la_centena(): void
    {
        $this->assertSame(2900, $this->precios->precioCliente(2873));
    }

    public function test_un_precio_que_ya_es_centena_no_cambia(): void
    {
        $this->assertSame(2900, $this->precios->precioCliente(2900));
    }

    public function test_un_precio_menor_a_100_sube_a_100(): void
    {
        $this->assertSame(100, $this->precios->precioCliente(40));
    }

    public function test_el_total_es_la_suma_exacta_sin_volver_a_redondear(): void
    {
        $items = [
            ['precio_unitario' => 2900, 'cantidad' => 2], // 2 lb de tomate = 5.800
            ['precio_unitario' => 1750, 'cantidad' => 3], // 3 lb de papa   = 5.250
        ];

        // 5.800 + 5.250 + 5.000 de domicilio = 16.050 (no se redondea a 16.100)
        $this->assertSame(16050, $this->precios->totalPedido($items, 5000));
    }

    public function test_un_pedido_sin_domicilio_suma_solo_los_productos(): void
    {
        $items = [['precio_unitario' => 2900, 'cantidad' => 2]];

        $this->assertSame(5800, $this->precios->totalPedido($items, 0));
    }

    public function test_el_descuento_se_resta_del_total(): void
    {
        $items = [['precio_unitario' => 2900, 'cantidad' => 2]];

        $this->assertSame(9800, $this->precios->totalPedido($items, 5000, 1000));
    }
}
