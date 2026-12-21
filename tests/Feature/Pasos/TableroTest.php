<?php

namespace Tests\Feature\Pasos;

use App\Services\PasosPedidoService;

/**
 * Spec 004 · RF-16 y RNF-2: tablero por días con columnas por paso.
 */
class TableroTest extends PasosTestCase
{
    public function test_agrupa_por_dia_y_por_paso_y_resalta_fuera_de_plazo(): void
    {
        $confirmado = $this->pedidoDeMarta(false, '2026-12-23');
        app(PasosPedidoService::class)->confirmar($confirmado, $this->admin());
        $olvide = $this->pedidoDeMarta(true, '2026-12-21');

        $html = $this->actingAs($this->admin())->get(route('tablero'))->assertOk()->getContent();

        $this->assertStringContainsString('lunes 21/12', $html);
        $this->assertStringContainsString('miércoles 23/12', $html);
        $this->assertStringContainsString($confirmado->numero, $html);
        $this->assertStringContainsString($olvide->numero, $html);
        $this->assertStringContainsString('Fuera de plazo', $html);

        // El pedido confirmado aparece después del título de la columna "Confirmado" del miércoles.
        $miercoles = substr($html, strpos($html, 'miércoles 23/12'));
        $this->assertLessThan(strpos($miercoles, $confirmado->numero), strpos($miercoles, 'Confirmado'));
    }

    public function test_los_cancelados_no_salen_y_se_puede_cambiar_de_semana(): void
    {
        $pedido = $this->pedidoDeMarta(false, '2026-12-23');
        app(PasosPedidoService::class)->cancelar($pedido, $this->admin(), 'prueba');

        $this->actingAs($this->admin())->get(route('tablero'))->assertOk()->assertDontSee($pedido->numero);
        $this->actingAs($this->admin())->get(route('tablero', ['desde' => '2026-12-28']))
            ->assertOk()->assertSee('lunes 28/12')->assertDontSee('miércoles 23/12');
    }

    public function test_esta_en_el_menu_y_sirve_en_el_celular(): void
    {
        $this->pedidoDeMarta();
        $html = $this->actingAs($this->admin())->get(route('tablero'))->assertOk()->getContent();

        $this->assertStringContainsString('row-cols-1 row-cols-md-4', $html);
        $this->assertStringContainsString('<span>Tablero</span>', $html);
    }

    public function test_el_repartidor_no_ve_el_tablero(): void
    {
        $this->actingAs($this->repartidorConUsuario()->user)->get(route('tablero'))->assertForbidden();
    }
}
