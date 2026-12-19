<?php

namespace App\Services;

/**
 * Reglas de precio del negocio (spec 001).
 * Todo valor de dinero es un entero en pesos colombianos (COP), sin centavos.
 */
class PrecioService
{
    /**
     * RF-13: precio por libra que ve el cliente, redondeado SIEMPRE hacia arriba a la centena.
     * Ejemplos: 2.873 → 2.900 · 2.900 → 2.900 · 40 → 100.
     */
    public function precioCliente(int $precio): int
    {
        // Aritmética entera: sumar 99 y dividir entre 100 equivale a "techo" sin usar decimales.
        return intdiv($precio + 99, 100) * 100;
    }

    /**
     * RF-14: total del pedido = suma exacta de (precio × cantidad) + domicilio − descuento.
     * No se vuelve a redondear: el cliente paga exactamente lo que pidió.
     *
     * @param  array<int, array{precio_unitario:int, cantidad:int}>  $items
     */
    public function totalPedido(array $items, int $domicilio, int $descuento = 0): int
    {
        $productos = 0;

        foreach ($items as $item) {
            $productos += $item['precio_unitario'] * $item['cantidad'];
        }

        return $productos + $domicilio - $descuento;
    }
}
