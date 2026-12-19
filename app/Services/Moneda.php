<?php

namespace App\Services;

/**
 * Formato de dinero colombiano (spec 001 · RF-1).
 * Se usa en vistas (@cop), PDF y mensajes de WhatsApp para que todo se vea igual.
 */
class Moneda
{
    /** 12500 → "$12.500" · null → "$0" */
    public static function cop(int|float|string|null $valor): string
    {
        return '$'.number_format((int) round((float) $valor), 0, ',', '.');
    }
}
