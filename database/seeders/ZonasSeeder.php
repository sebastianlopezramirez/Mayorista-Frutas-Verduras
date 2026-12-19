<?php

namespace Database\Seeders;

use App\Models\Zona;
use Illuminate\Database\Seeder;

/**
 * Spec 001 · RF-15: el piloto arranca solo en Envigado.
 * Costo de domicilio de ejemplo ($5.000): el dueño lo ajusta en Zonas.
 */
class ZonasSeeder extends Seeder
{
    public function run(): void
    {
        Zona::firstOrCreate(['nombre' => 'Envigado'], [
            'distrito' => 'Envigado',
            'costo_delivery' => 5000,
            'tiempo_estimado_min' => 45,
            'monto_minimo_pedido' => 0,
            'activo' => true,
        ]);
    }
}
