<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;

/**
 * Spec 001 · RF-15: 10 productos de EJEMPLO para probar (precio por libra, en pesos).
 * Quedan marcados con es_ejemplo = true y se borran todos antes de lanzar.
 * Los precios son de prueba: los reales salen de las cotizaciones de los proveedores.
 */
class ProductosSeeder extends Seeder
{
    public function run(): void
    {
        $productos = [
            // [categoría, código, nombre, precio por libra]
            ['verduras', 'EJ-TOM', 'Tomate chonto',           2900],
            ['verduras', 'EJ-CEB', 'Cebolla cabezona blanca', 2400],
            ['verduras', 'EJ-PAP', 'Papa pastusa',            1800],
            ['verduras', 'EJ-ZAN', 'Zanahoria',               1700],
            ['frutas',   'EJ-BAN', 'Banano',                  2000],
            ['frutas',   'EJ-MAN', 'Mango tommy',             3500],
            ['frutas',   'EJ-MOR', 'Mora de Castilla',        4500],
            ['frutas',   'EJ-LIM', 'Limón tahití',            2600],
            ['granos',   'EJ-FRI', 'Fríjol cargamanto',       9000],
            ['granos',   'EJ-LEN', 'Lenteja',                 5500],
        ];

        $categorias = Categoria::pluck('id', 'slug');

        foreach ($productos as [$categoria, $codigo, $nombre, $precio]) {
            Producto::firstOrCreate(['codigo' => $codigo], [
                'categoria_id' => $categorias[$categoria],
                'nombre' => $nombre,
                'precio' => $precio,
                'unidad' => 'libra',
                'paso_gramos' => 500,
                'stock' => 100,
                'disponible' => true,
                'activo' => true,
                'es_ejemplo' => true,
            ]);
        }
    }
}
