<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

/** Spec 001 · RF-15: solo frutas, verduras y granos (brief). */
class CategoriasSeeder extends Seeder
{
    public function run(): void
    {
        $categorias = [
            ['nombre' => 'Frutas',   'slug' => 'frutas',   'icono' => 'bi-apple',  'color' => '#E8590C', 'orden' => 1],
            ['nombre' => 'Verduras', 'slug' => 'verduras', 'icono' => 'bi-flower1', 'color' => '#2F9E44', 'orden' => 2],
            ['nombre' => 'Granos',   'slug' => 'granos',   'icono' => 'bi-basket', 'color' => '#A0522D', 'orden' => 3],
        ];

        foreach ($categorias as $cat) {
            Categoria::firstOrCreate(['slug' => $cat['slug']], array_merge($cat, ['activo' => true]));
        }
    }
}
