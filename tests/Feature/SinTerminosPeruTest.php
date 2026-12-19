<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Spec 001 · RF-4 / RNF-2: ninguna pantalla, PDF o mensaje muestra términos de Perú.
 * Recorre las vistas (pantallas y PDF) y el código de app/ (mensajes y validaciones).
 *
 * Mayúsculas exactas para siglas (así el nombre de columna `dni` no cuenta);
 * sin importar mayúsculas para palabras (Yape, yape, YAPE…).
 */
class SinTerminosPeruTest extends TestCase
{
    private const SIGLAS = '/S\/\s|\bPEN\b|\bRUC\b|\bDNI\b|\bIGV\b/';

    private const PALABRAS = '/\bsoles\b|\byape\b|\bplin\b|\bboletas?\b|\bLima\b|Miraflores/i';

    /** @return array<string, string> ruta => contenido */
    private function archivos(): array
    {
        $archivos = [];
        foreach ([resource_path('views'), app_path()] as $carpeta) {
            foreach (File::allFiles($carpeta) as $archivo) {
                $archivos[$archivo->getRelativePathname()] = $archivo->getContents();
            }
        }

        return $archivos;
    }

    public function test_no_quedan_terminos_de_peru(): void
    {
        $hallazgos = [];
        foreach ($this->archivos() as $ruta => $contenido) {
            foreach (explode("\n", $contenido) as $n => $linea) {
                if (preg_match(self::SIGLAS, $linea) || preg_match(self::PALABRAS, $linea)) {
                    $hallazgos[] = $ruta.':'.($n + 1).'  '.trim($linea);
                }
            }
        }

        $this->assertSame([], $hallazgos, "Quedan términos de Perú:\n".implode("\n", $hallazgos));
    }
}
