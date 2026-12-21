<?php

namespace App\Services;

use App\Models\Pedido;
use App\Models\PedidoItem;
use Illuminate\Validation\ValidationException;

/**
 * Spec 004 · RF-9 y RF-10: cero tolerancia.
 * Se cobra solo lo entregado, redondeado hacia arriba a la centena, y nunca más de lo pedido.
 */
class PesoRealService
{
    public function __construct(private PrecioService $precios) {}

    /**
     * $real: gramos si el producto se pidió por libra; unidades si se pidió por unidad.
     * Ejemplo: 2 lb de tomate ($5.800, 1.000 g), real 900 g → $5.220 → $5.300.
     */
    public function subtotalReal(PedidoItem $item, int $real): int
    {
        $pedido = $item->forma === 'unidad' ? (int) $item->cantidad : (int) $item->gramos;

        if ($real < 0) {
            throw ValidationException::withMessages(["reales.{$item->id}" => 'El valor real no puede ser negativo.']);
        }
        if ($real > $pedido) {
            throw ValidationException::withMessages([
                "reales.{$item->id}" => "{$item->nombre_producto}: nunca se entrega más de lo pedido.",
            ]);
        }
        if ($real === 0 || $pedido === 0) {
            return 0;
        }

        if ($item->forma === 'unidad') {
            return min($item->precio_unitario * $real, $item->subtotal);
        }

        // Proporcional al peso pedido (sirve para cualquier paso de peso), en enteros: techo de subtotal × real / pedido.
        $proporcional = intdiv($item->subtotal * $real + $pedido - 1, $pedido);

        return min($this->precios->precioCliente($proporcional), $item->subtotal);
    }

    /** RF-10: productos reales + domicilio − descuento. */
    public function totalFinal(Pedido $pedido): int
    {
        $productos = (int) $pedido->items->sum('subtotal_real');

        return max(0, $productos + (int) $pedido->costo_delivery - (int) $pedido->descuento);
    }
}
