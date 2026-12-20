<?php

namespace Tests\Unit;

use App\Services\CalendarioService;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Spec 002 · RF-11, RF-12, RF-12b y RF-18: ciclo semanal de la mayorista.
 * Pedidos de lunes a sábado; entregas de miércoles a lunes (martes no);
 * mínimo 2 días; como máximo hasta el lunes siguiente. Semana de ejemplo: lunes 21-12-2026.
 */
class CalendarioServiceTest extends TestCase
{
    private CalendarioService $calendario;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calendario = new CalendarioService(
            diasPedido: [1, 2, 3, 4, 5, 6],
            diasEntrega: [1, 3, 4, 5, 6, 7],
            anticipacionDias: 2,
            diaCierre: 1,
            franjas: ['08:00-12:00', '14:00-18:00'],
        );
    }

    private function dia(string $fechaHora): CarbonImmutable
    {
        return CarbonImmutable::parse($fechaHora, 'America/Bogota');
    }

    public static function semana(): array
    {
        return [
            'lunes' => ['2026-12-21 09:00', ['2026-12-23', '2026-12-24', '2026-12-25', '2026-12-26', '2026-12-27', '2026-12-28']],
            'martes' => ['2026-12-22 09:00', ['2026-12-24', '2026-12-25', '2026-12-26', '2026-12-27', '2026-12-28']],
            'miércoles' => ['2026-12-23 09:00', ['2026-12-25', '2026-12-26', '2026-12-27', '2026-12-28']],
            'jueves' => ['2026-12-24 09:00', ['2026-12-26', '2026-12-27', '2026-12-28']],
            'viernes 11:30 p. m.' => ['2026-12-25 23:30', ['2026-12-27', '2026-12-28']],
            'sábado' => ['2026-12-26 09:00', ['2026-12-28']],
            'domingo' => ['2026-12-27 09:00', []],
        ];
    }

    #[DataProvider('semana')]
    public function test_fechas_por_dia_de_la_semana(string $hoy, array $esperadas): void
    {
        $this->assertSame($esperadas, $this->calendario->fechasDisponibles($this->dia($hoy)));
    }

    public function test_el_martes_nunca_se_entrega(): void
    {
        foreach (self::semana() as [$hoy]) {
            foreach ($this->calendario->fechasDisponibles($this->dia($hoy)) as $fecha) {
                $this->assertNotSame(2, CarbonImmutable::parse($fecha)->dayOfWeekIso, "$fecha es martes");
            }
        }
    }

    public function test_el_domingo_no_es_dia_de_pedidos(): void
    {
        $this->assertFalse($this->calendario->diaDePedidos($this->dia('2026-12-27 09:00')));
        $this->assertTrue($this->calendario->diaDePedidos($this->dia('2026-12-21 09:00')));
    }

    public function test_valida_fecha_y_franja(): void
    {
        $lunes = $this->dia('2026-12-21 09:00');

        $this->assertTrue($this->calendario->esFechaValida('2026-12-23', '08:00-12:00', $lunes));
        $this->assertFalse($this->calendario->esFechaValida('2026-12-22', '08:00-12:00', $lunes), 'martes');
        $this->assertFalse($this->calendario->esFechaValida('2026-12-29', '08:00-12:00', $lunes), 'pasa del lunes siguiente');
        $this->assertFalse($this->calendario->esFechaValida('2026-12-23', '06:00-08:00', $lunes), 'franja que no existe');
        $this->assertFalse($this->calendario->esFechaValida('no-es-fecha', '08:00-12:00', $lunes));
    }

    public function test_se_cancela_hasta_las_1159_pm_del_dia_anterior(): void
    {
        $this->assertTrue($this->calendario->puedeCancelar('2026-12-26', 'pendiente', $this->dia('2026-12-25 23:59')));
        $this->assertFalse($this->calendario->puedeCancelar('2026-12-26', 'pendiente', $this->dia('2026-12-26 00:00')));
        $this->assertTrue($this->calendario->puedeCancelar('2026-12-26', 'confirmado', $this->dia('2026-12-24 10:00')));
        $this->assertFalse($this->calendario->puedeCancelar('2026-12-26', 'cancelado', $this->dia('2026-12-24 10:00')));
        $this->assertFalse($this->calendario->puedeCancelar('2026-12-26', 'en_camino', $this->dia('2026-12-24 10:00')));
    }
}
