<?php

namespace Tests\Feature\Pasos;

use App\Models\Pedido;
use App\Services\PasosPedidoService;

/**
 * Spec 004 · RF-8, RF-10, RF-11 y RF-12: peso real, total final, repartidor y WhatsApp.
 * Pedido de Marta: 2 lb de tomate ($5.800) + 3 tomates por unidad ($1.800).
 */
class DespacharPedidoTest extends PasosTestCase
{
    private function confirmado(): Pedido
    {
        $pedido = $this->pedidoDeMarta();
        app(PasosPedidoService::class)->confirmar($pedido, $this->admin());

        return $pedido->fresh('items');
    }

    /** @return array<int, string> */
    private function reales(Pedido $pedido, string $libras, string $unidades): array
    {
        $libra = $pedido->items->firstWhere('forma', 'libra');
        $unidad = $pedido->items->firstWhere('forma', 'unidad');

        return [$libra->id => $libras, $unidad->id => $unidades];
    }

    public function test_despacha_con_peso_real_menor_y_baja_el_total(): void
    {
        $pedido = $this->confirmado();
        $repartidor = $this->repartidorConUsuario();
        $estimado = $pedido->total;

        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => $this->reales($pedido, '1,8', '2'),
            'repartidor_id' => $repartidor->id,
        ])->assertRedirect(route('pedidos.show', $pedido))->assertSessionHasNoErrors();

        $pedido->refresh()->load('items');
        $this->assertSame('en_camino', $pedido->estado);
        $this->assertSame(900, $pedido->items->firstWhere('forma', 'libra')->gramos_real);
        $this->assertSame(5300, $pedido->items->firstWhere('forma', 'libra')->subtotal_real);
        $this->assertSame(1200, $pedido->items->firstWhere('forma', 'unidad')->subtotal_real);
        // Estimado: 5.800 + 1.800 + domicilio. Final: 5.300 + 1.200 + domicilio.
        $this->assertSame($estimado - 1100, $pedido->total_final);
        $this->assertSame($repartidor->id, $pedido->repartidor_id);
        $this->assertSame('en_camino', $pedido->entregas()->first()->estado);

        $mensaje = urldecode(session('whatsapp'));
        $this->assertStringContainsString('en camino', $mensaje);
        $this->assertStringContainsString('Andrés', $mensaje);
        $this->assertStringContainsString('llevamos 1,8 lb de 2 lb', $mensaje);
        $this->assertStringContainsString('llevamos 2 de 3 und', $mensaje);
    }

    public function test_no_acepta_mas_de_lo_pedido(): void
    {
        $pedido = $this->confirmado();

        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => $this->reales($pedido, '2,2', '3'),
            'repartidor_id' => $this->repartidorConUsuario()->id,
        ])->assertSessionHasErrors();

        $this->assertSame('confirmado', $pedido->fresh()->estado);
        $this->assertNull($pedido->fresh()->total_final);
    }

    public function test_exige_repartidor_y_todos_los_pesos(): void
    {
        $pedido = $this->confirmado();

        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => $this->reales($pedido, '2', '3'),
        ])->assertSessionHasErrors('repartidor_id');

        $libra = $pedido->items->firstWhere('forma', 'libra');
        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => [$libra->id => '2'],
            'repartidor_id' => $this->repartidorConUsuario()->id,
        ])->assertSessionHasErrors();

        $this->assertSame('confirmado', $pedido->fresh()->estado);
    }

    public function test_todo_en_cero_no_se_despacha(): void
    {
        $pedido = $this->confirmado();

        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => $this->reales($pedido, '0', '0'),
            'repartidor_id' => $this->repartidorConUsuario()->id,
        ])->assertSessionHasErrors('reales');

        $this->assertSame('confirmado', $pedido->fresh()->estado);
    }

    public function test_un_pendiente_no_se_despacha(): void
    {
        $pedido = $this->pedidoDeMarta()->load('items');

        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => $this->reales($pedido, '2', '3'),
            'repartidor_id' => $this->repartidorConUsuario()->id,
        ])->assertSessionHasErrors('estado');
    }

    public function test_el_detalle_muestra_el_formulario_y_luego_el_total_final(): void
    {
        $pedido = $this->confirmado();
        $repartidor = $this->repartidorConUsuario();

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertOk()->assertSee('Peso real (nunca más de lo pedido)')->assertSee('Despachar');

        $this->actingAs($this->admin())->post(route('pedidos.despachar', $pedido), [
            'reales' => $this->reales($pedido, '1,8', '3'), 'repartidor_id' => $repartidor->id,
        ]);

        $this->actingAs($this->admin())->get(route('pedidos.show', $pedido))
            ->assertOk()->assertSee('Total final')->assertDontSee('Peso real (nunca más de lo pedido)');
    }

    public function test_asignar_desde_entregas_ya_no_despacha(): void
    {
        $pedido = $this->confirmado();

        $this->actingAs($this->admin())->post(route('entregas.asignar'), [
            'pedido_id' => $pedido->id, 'repartidor_id' => $this->repartidorConUsuario()->id,
        ])->assertRedirect(route('pedidos.show', $pedido));

        $this->assertSame('confirmado', $pedido->fresh()->estado);
    }
}
