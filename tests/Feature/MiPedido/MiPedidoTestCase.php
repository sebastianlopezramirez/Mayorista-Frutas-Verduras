<?php

namespace Tests\Feature\MiPedido;

use App\Models\Pedido;
use App\Services\PasosPedidoService;
use Tests\Feature\Pasos\PasosTestCase;

/**
 * Spec 005 · base: lunes 2026-12-21 09:00 (Bogotá), clienta Marta (de la tienda y de la 004).
 */
abstract class MiPedidoTestCase extends PasosTestCase
{
    /** "Olvidé" para hoy al que el coordinador le propone el jueves 24 en la mañana. */
    protected function conFechaPropuesta(string $fecha = '2026-12-24'): Pedido
    {
        $pedido = $this->pedidoDeMarta(true, '2026-12-21');
        app(PasosPedidoService::class)->proponerFecha($pedido, $this->admin(), $fecha, '08:00-12:00');

        return $pedido->fresh();
    }
}
