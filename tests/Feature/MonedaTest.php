<?php

namespace Tests\Feature;

use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Spec 001 · RF-2 / RNF-3: todo valor de dinero se guarda en pesos enteros, sin centavos.
 */
class MonedaTest extends TestCase
{
    use RefreshDatabase;

    /** Columnas de dinero (tabla => columnas). cupones.valor queda fuera: puede ser un porcentaje. */
    private const COLUMNAS_DE_DINERO = [
        'productos' => ['precio', 'precio_delivery'],
        'pedidos' => ['subtotal', 'costo_delivery', 'descuento', 'total'],
        'pedido_items' => ['precio_unitario', 'subtotal'],
        'pagos' => ['monto', 'vuelto'],
        'zonas' => ['costo_delivery', 'monto_minimo_pedido'],
        'movimientos_stock' => ['costo_unitario'],
        'cupones' => ['monto_minimo', 'descuento_maximo'],
    ];

    public function test_guarda_enteros(): void
    {
        foreach (self::COLUMNAS_DE_DINERO as $tabla => $columnas) {
            foreach ($columnas as $columna) {
                $this->assertSame(
                    'integer',
                    Schema::getColumnType($tabla, $columna),
                    "La columna {$tabla}.{$columna} debe ser un entero (COP sin centavos)."
                );
            }
        }
    }

    public function test_un_precio_guardado_vuelve_como_entero(): void
    {
        $categoria = DB::table('categorias')->insertGetId([
            'nombre' => 'Verduras', 'slug' => 'verduras', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('productos')->insert([
            'categoria_id' => $categoria, 'codigo' => 'TOM-01', 'nombre' => 'Tomate',
            'precio' => 2900, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->assertSame(2900, Producto::first()->precio);
    }
}
