<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Spec 001 · RF-3: fechas y horas en la hora de Colombia (America/Bogota).
 */
class HoraTest extends TestCase
{
    public function test_la_aplicacion_usa_la_hora_de_colombia(): void
    {
        $this->assertSame('America/Bogota', config('app.timezone'));
    }

    public function test_un_pedido_a_las_1130_pm_queda_en_la_fecha_de_colombia(): void
    {
        // 04:30 del 20 de diciembre en UTC = 11:30 p. m. del 19 de diciembre en Colombia (UTC-5)
        $this->travelTo(Carbon::parse('2026-12-20 04:30:00', 'UTC'));

        $this->assertSame('2026-12-19', now()->toDateString());
        $this->assertSame('23:30', now()->format('H:i'));
    }
}
