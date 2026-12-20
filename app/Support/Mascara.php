<?php

namespace App\Support;

/**
 * Spec 002 · RF-3 y RF-5: con solo el celular no se muestran datos completos.
 */
class Mascara
{
    /**
     * Deja el primer número (la calle o carrera) y tapa los demás.
     * "Cra 41 # 40 Sur 15" → "Cra 41 # ·· Sur ··".
     */
    public static function direccion(?string $direccion): string
    {
        $primero = true;

        return (string) preg_replace_callback('/\d+[A-Za-z]?/', function ($m) use (&$primero) {
            if ($primero) {
                $primero = false;

                return $m[0];
            }

            return '··';
        }, (string) $direccion);
    }

    public static function primerNombre(?string $nombre): string
    {
        return strtok(trim((string) $nombre), ' ') ?: '';
    }
}
