<?php

namespace Tests\Feature\Tienda;

use App\Models\Pedido;
use App\Services\NotificacionService;

/**
 * Spec 002 · RF-10, RF-15, RF-16 y RF-20: resumen, confirmar y "Pedido recibido".
 */
class PedirConfirmarTest extends TiendaTestCase
{
    private function hastaResumen(): void
    {
        $this->entrarComoMarta();
        $this->carritoConUnidades();
        $this->entrega();
    }

    public function test_el_resumen_trae_total_estimado_y_aviso_de_peso_real(): void
    {
        $this->hastaResumen();

        // 3 tomates × $600 = $1.800 · 2 lb de piña × $2.500 = $5.000 · domicilio $5.000 → $11.800
        $this->get(route('tienda.resumen'))
            ->assertOk()
            ->assertSee('$1.800')
            ->assertSee('$5.000')
            ->assertSee('$11.800')
            ->assertSee('Se cobra el peso real entregado, nunca más de lo que pediste');
    }

    public function test_confirmar_crea_el_pedido_pendiente_del_cliente(): void
    {
        $this->hastaResumen();

        $respuesta = $this->post(route('tienda.confirmar'));

        $pedido = Pedido::with('items')->sole();
        $respuesta->assertRedirect(route('tienda.recibido', $pedido->numero));
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertSame('cliente', $pedido->origen);
        $this->assertNull($pedido->user_id);
        $this->assertFalse($pedido->fuera_de_plazo);
        $this->assertSame('2026-12-23', $pedido->fecha_programada->toDateString());
        $this->assertSame('08:00-12:00', $pedido->franja);
        $this->assertSame('El portero', $pedido->quien_recibe);
        $this->assertSame('Portería', $pedido->donde_dejar);
        $this->assertSame('Tomates no muy maduros', $pedido->notas);
        $this->assertSame('efectivo', $pedido->tipo_pago);
        $this->assertSame(11800, $pedido->total);

        $unidad = $pedido->items->firstWhere('forma', 'unidad');
        $this->assertSame([3, 600, 1800, null], [$unidad->cantidad, $unidad->precio_unitario, $unidad->subtotal, $unidad->gramos]);
        $libra = $pedido->items->firstWhere('forma', 'libra');
        $this->assertSame([2, 2500, 5000, 1000], [$libra->cantidad, $libra->precio_unitario, $libra->subtotal, $libra->gramos]);

        $this->assertSame('semanal', $this->marta->fresh()->frecuencia);
    }

    public function test_usa_los_precios_de_hoy_al_confirmar(): void
    {
        $this->hastaResumen();
        $this->pina->update(['precio' => 2700]);

        $this->post(route('tienda.confirmar'));

        $this->assertSame(2700, Pedido::sole()->items->firstWhere('forma', 'libra')->precio_unitario);
    }

    public function test_pedido_recibido_con_comprobante_y_whatsapp_del_negocio(): void
    {
        $this->hastaResumen();
        $this->post(route('tienda.confirmar'));
        $pedido = Pedido::sole();

        $this->get(route('tienda.recibido', $pedido->numero))
            ->assertOk()
            ->assertSee('Pedido recibido')
            ->assertSee($pedido->numero)
            ->assertSee('$11.800')
            ->assertSee('https://wa.me/573137921336', false);
    }

    public function test_otra_sesion_no_ve_el_pedido_recibido(): void
    {
        $this->hastaResumen();
        $this->post(route('tienda.confirmar'));
        $numero = Pedido::sole()->numero;

        $this->flushSession();
        $this->get(route('tienda.recibido', $numero))->assertNotFound();
    }

    public function test_un_solo_pedido_por_fecha(): void
    {
        $this->hastaResumen();
        $this->post(route('tienda.confirmar'));

        $this->carritoBasico();
        $this->entrega()->assertSessionHasErrors('fecha');
        $this->assertSame(1, Pedido::count());
    }

    public function test_el_comprobante_dice_und_para_lo_pedido_por_unidad(): void
    {
        $this->hastaResumen();
        $this->post(route('tienda.confirmar'));

        $mensaje = app(NotificacionService::class)->mensajeComprobante(Pedido::sole());
        $this->assertStringContainsString('Tomate de prueba: 3 und × $600/und = $1.800', $mensaje);
        $this->assertStringContainsString('Piña de prueba: 2 lb × $2.500/lb = $5.000', $mensaje);
    }
}
