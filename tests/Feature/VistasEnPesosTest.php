<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Spec 001 · RF-1 y RF-4: las pantallas muestran pesos colombianos, nunca soles ("S/").
 */
class VistasEnPesosTest extends TestCase
{
    /** Carpetas de resources/views ya convertidas a pesos (T6; T7 agrega el resto). */
    private const CARPETAS = ['pedidos', 'pagos', 'comprobantes'];

    public function test_las_vistas_no_muestran_soles(): void
    {
        $encontrados = [];

        foreach (self::CARPETAS as $carpeta) {
            foreach (File::allFiles(resource_path("views/{$carpeta}")) as $archivo) {
                foreach (file($archivo->getPathname()) as $n => $linea) {
                    if (str_contains($linea, 'S/')) {
                        $encontrados[] = "{$carpeta}/{$archivo->getFilename()}:".($n + 1);
                    }
                }
            }
        }

        $this->assertSame([], $encontrados, 'Aún hay "S/" en: '.implode(', ', $encontrados));
    }

    public function test_los_montos_no_se_muestran_con_dos_decimales(): void
    {
        $encontrados = [];

        foreach (self::CARPETAS as $carpeta) {
            foreach (File::allFiles(resource_path("views/{$carpeta}")) as $archivo) {
                $contenido = file_get_contents($archivo->getPathname());
                if (preg_match('/number_format\([^)]*,\s*2\)|toFixed\(2\)/', $contenido)) {
                    $encontrados[] = "{$carpeta}/{$archivo->getFilename()}";
                }
            }
        }

        $this->assertSame([], $encontrados, 'Montos con 2 decimales en: '.implode(', ', $encontrados));
    }
}
