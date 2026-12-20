<?php

namespace App\Services;

use App\Models\Configuracion;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Spec 002 · ciclo semanal de la mayorista (RF-11, RF-12, RF-12b, RF-18).
 * Es "puro": recibe la fecha de hoy, así se prueba cada día de la semana sin depender del reloj.
 * Días en formato ISO: 1 = lunes … 7 = domingo.
 */
class CalendarioService
{
    /**
     * @param  int[]  $diasPedido  días en que el cliente puede pedir
     * @param  int[]  $diasEntrega  días en que se entrega
     * @param  int  $diaCierre  se entrega como máximo hasta la próxima vez que llegue este día
     * @param  string[]  $franjas  p. ej. "08:00-12:00"
     */
    public function __construct(
        private array $diasPedido,
        private array $diasEntrega,
        private int $anticipacionDias,
        private int $diaCierre,
        private array $franjas,
    ) {}

    /** Lee el ciclo que el admin dejó en Configuración. */
    public static function desdeConfiguracion(): self
    {
        $lista = fn (string $clave, string $porDefecto) => array_values(array_filter(array_map(
            'trim', explode(',', (string) Configuracion::obtener($clave, $porDefecto))
        ), fn ($v) => $v !== ''));

        return new self(
            diasPedido: array_map('intval', $lista('ciclo_dias_pedido', '1,2,3,4,5,6')),
            diasEntrega: array_map('intval', $lista('ciclo_dias_entrega', '1,3,4,5,6,7')),
            anticipacionDias: (int) Configuracion::obtener('ciclo_anticipacion_dias', 2),
            diaCierre: (int) Configuracion::obtener('ciclo_dia_cierre', 1),
            franjas: $lista('ciclo_franjas', '08:00-12:00,14:00-18:00'),
        );
    }

    /** RF-12b: ¿hoy se reciben pedidos? */
    public function diaDePedidos(CarbonInterface $hoy): bool
    {
        return in_array($hoy->dayOfWeekIso, $this->diasPedido, true);
    }

    /**
     * RF-12: fechas que se le ofrecen al cliente (Y-m-d), de la más cercana a la más lejana.
     *
     * @return string[]
     */
    public function fechasDisponibles(CarbonInterface $hoy): array
    {
        if (! $this->diaDePedidos($hoy)) {
            return [];
        }

        $dia = CarbonImmutable::parse($hoy->toDateString());
        $limite = $dia->addDay();
        while ($limite->dayOfWeekIso !== $this->diaCierre) {
            $limite = $limite->addDay();
        }

        $fechas = [];
        for ($d = $dia->addDays($this->anticipacionDias); $d->lte($limite); $d = $d->addDay()) {
            if (in_array($d->dayOfWeekIso, $this->diasEntrega, true)) {
                $fechas[] = $d->toDateString();
            }
        }

        return $fechas;
    }

    /** RF-12: la fecha y la franja que llegan del navegador se revisan otra vez en el servidor. */
    public function esFechaValida(string $fecha, string $franja, CarbonInterface $hoy): bool
    {
        return in_array($fecha, $this->fechasDisponibles($hoy), true)
            && in_array($franja, $this->franjas, true);
    }

    /** @return string[] */
    public function franjas(): array
    {
        return $this->franjas;
    }

    /** RF-18: se cancela hasta las 11:59 p. m. del día anterior a la entrega. */
    public function puedeCancelar(string $fechaEntrega, string $estado, CarbonInterface $ahora): bool
    {
        if (in_array($estado, ['cancelado', 'entregado', 'en_camino', 'devuelto'], true)) {
            return false;
        }

        $inicioDelDia = CarbonImmutable::parse(substr($fechaEntrega, 0, 10), $ahora->getTimezone());

        return $ahora->lt($inicioDelDia);
    }
}
