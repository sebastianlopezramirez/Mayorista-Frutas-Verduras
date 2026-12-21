<?php

namespace Tests\Feature\Pasos;

use App\Models\PedidoPaso;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 004 · T1: columnas y tabla nuevas.
 */
class ModeloPasosTest extends PasosTestCase
{
    public function test_existen_las_columnas_del_peso_real_y_la_linea_de_tiempo(): void
    {
        $this->assertTrue(Schema::hasColumns('pedido_items', ['gramos_real', 'cantidad_real', 'subtotal_real']));
        $this->assertTrue(Schema::hasColumns('pedidos', ['total_final', 'fecha_propuesta']));
        $this->assertTrue(Schema::hasColumns('pedido_pasos', ['pedido_id', 'de', 'a', 'user_id', 'motivo', 'created_at']));
    }

    public function test_el_total_a_cobrar_es_el_estimado_hasta_que_hay_peso_real(): void
    {
        $pedido = $this->pedidoDeMarta();
        $this->assertNull($pedido->total_final);
        $this->assertSame($pedido->total, $pedido->total_a_cobrar);

        $pedido->update(['total_final' => 9000]);
        $this->assertSame(9000, $pedido->fresh()->total_a_cobrar);
    }

    public function test_los_pasos_quedan_en_orden_con_su_hora(): void
    {
        $pedido = $this->pedidoDeMarta();
        PedidoPaso::create(['pedido_id' => $pedido->id, 'de' => 'pendiente', 'a' => 'confirmado']);
        $this->travel(5)->minutes();
        PedidoPaso::create(['pedido_id' => $pedido->id, 'de' => 'confirmado', 'a' => 'en_camino']);

        $this->assertSame(['confirmado', 'en_camino'], $pedido->pasos()->pluck('a')->all());
        $this->assertNotNull($pedido->pasos->first()->created_at);
    }
}
