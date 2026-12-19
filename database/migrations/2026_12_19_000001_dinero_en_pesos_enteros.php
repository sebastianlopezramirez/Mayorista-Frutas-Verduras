<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 001 · RF-2: el dinero se guarda en pesos colombianos enteros (sin centavos).
 * Cambia cada columna de dinero de decimal(…, 2) a entero sin signo, conservando nulos y valores por defecto.
 * cupones.valor se queda decimal porque puede ser un porcentaje.
 */
return new class extends Migration
{
    /** tabla => [columna => [nullable, default]] */
    private array $columnas = [
        'productos' => ['precio' => [false, null], 'precio_delivery' => [true, null]],
        'pedidos' => ['subtotal' => [false, 0], 'costo_delivery' => [false, 0], 'descuento' => [false, 0], 'total' => [false, 0]],
        'pedido_items' => ['precio_unitario' => [false, null], 'subtotal' => [false, null]],
        'pagos' => ['monto' => [false, null], 'vuelto' => [false, 0]],
        'zonas' => ['costo_delivery' => [false, 0], 'monto_minimo_pedido' => [false, 0]],
        'movimientos_stock' => ['costo_unitario' => [true, null]],
        'cupones' => ['monto_minimo' => [false, 0], 'descuento_maximo' => [true, null]],
    ];

    public function up(): void
    {
        foreach ($this->columnas as $tabla => $columnas) {
            Schema::table($tabla, function (Blueprint $table) use ($columnas) {
                foreach ($columnas as $columna => [$nullable, $default]) {
                    $col = $table->unsignedInteger($columna)->nullable($nullable);
                    if ($default !== null) {
                        $col->default($default);
                    }
                    $col->change();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->columnas as $tabla => $columnas) {
            Schema::table($tabla, function (Blueprint $table) use ($columnas) {
                foreach ($columnas as $columna => [$nullable, $default]) {
                    $col = $table->decimal($columna, 10, 2)->nullable($nullable);
                    if ($default !== null) {
                        $col->default($default);
                    }
                    $col->change();
                }
            });
        }
    }
};
