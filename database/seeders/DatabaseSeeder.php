<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Spec 001 · RF-15: instalación limpia para Colombia.
 * Solo roles + administrador, configuración, categorías, zona Envigado y 10 productos de ejemplo.
 * Sin clientes, pedidos, cupones ni repartidores de prueba.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesPermisoSeeder::class,
            ConfiguracionSeeder::class,
            CategoriasSeeder::class,
            ZonasSeeder::class,
            ProductosSeeder::class,
        ]);
    }
}
