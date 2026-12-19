<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Spec 001 · RF-1 y RF-4: las pantallas muestran pesos colombianos, nunca soles ("S/").
 */
class VistasEnPesosTest extends TestCase
{
    /** Todas las vistas de resources/views (T6 convirtió pedidos, pagos y comprobantes; T7 el resto). */
    private function vistas(): array
    {
        return File::allFiles(resource_path('views'));
    }

    public function test_las_vistas_no_muestran_soles(): void
    {
        $encontrados = [];

        foreach ($this->vistas() as $archivo) {
            foreach (file($archivo->getPathname()) as $n => $linea) {
                if (str_contains($linea, 'S/')) {
                    $encontrados[] = $archivo->getRelativePathname().':'.($n + 1);
                }
            }
        }

        $this->assertSame([], $encontrados, 'Aún hay "S/" en: '.implode(', ', $encontrados));
    }

    public function test_los_montos_no_se_muestran_con_dos_decimales(): void
    {
        $encontrados = [];

        foreach ($this->vistas() as $archivo) {
            $contenido = file_get_contents($archivo->getPathname());
            if (preg_match('/number_format\([^)]*,\s*2\)|toFixed\(2\)/', $contenido)) {
                $encontrados[] = $archivo->getRelativePathname();
            }
        }

        $this->assertSame([], $encontrados, 'Montos con 2 decimales en: '.implode(', ', $encontrados));
    }
}
