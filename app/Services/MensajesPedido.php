<?php

namespace App\Services;

use App\Models\Pedido;
use App\Support\Mascara;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Spec 004 · RF-4, 6, 7 y 12: textos de WhatsApp de cada paso, listos para enviar con un toque.
 * Montos en pesos sin decimales y celular con +57 (RNF-3, vía NotificacionService::linkWhatsapp).
 */
class MensajesPedido
{
    private const DIAS = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    public function __construct(private NotificacionService $notificaciones) {}

    public static function fechaLarga(CarbonInterface|string|null $fecha): string
    {
        if (! $fecha) {
            return '';
        }
        $fecha = Carbon::parse($fecha);

        return self::DIAS[$fecha->dayOfWeekIso].' '.$fecha->format('d/m');
    }

    private function hola(Pedido $pedido): string
    {
        return 'Hola '.Mascara::primerNombre($pedido->cliente?->nombre).',';
    }

    public function confirmado(Pedido $pedido): string
    {
        return $this->hola($pedido)." tu pedido {$pedido->numero} quedó *confirmado* para el "
            .self::fechaLarga($pedido->fecha_programada)." entre {$pedido->franja}.\n"
            .'Total estimado: '.Moneda::cop($pedido->total).". Se cobra el peso real entregado, nunca más de lo que pediste.\n"
            .'Mira tu pedido aquí: '.$pedido->link_cliente."\n"
            .'¡Gracias por comprarnos!';
    }

    public function fechaPropuesta(Pedido $pedido, string $fechaOriginal): string
    {
        return $this->hola($pedido).' para el '.self::fechaLarga($fechaOriginal)." no alcanzamos con tu pedido {$pedido->numero}.\n"
            .'Te lo podemos llevar el *'.self::fechaLarga($pedido->fecha_programada)."* entre {$pedido->franja}. ¿Te sirve?\n"
            .'Respóndenos con un toque aquí: '.$pedido->link_cliente;
    }

    public function rechazado(Pedido $pedido, string $motivo): string
    {
        return $this->hola($pedido)." lo sentimos: no podemos entregar tu pedido {$pedido->numero}.\n"
            ."Motivo: {$motivo}.\n"
            .'Puedes hacer un pedido nuevo para la próxima fecha en '.route('tienda.inicio')."\n"
            .'Mira tu pedido aquí: '.$pedido->link_cliente;
    }

    /** RF-12: total final, lo que faltó y quién lo lleva. */
    public function enCamino(Pedido $pedido): string
    {
        $pedido->loadMissing(['items', 'repartidor']);
        $faltantes = [];
        foreach ($pedido->items as $item) {
            if ($item->forma === 'unidad' && $item->cantidad_real !== null && $item->cantidad_real < $item->cantidad) {
                $faltantes[] = "{$item->nombre_producto}: llevamos {$item->cantidad_real} de {$item->cantidad} und";
            } elseif ($item->forma !== 'unidad' && $item->gramos_real !== null && $item->gramos_real < $item->gramos) {
                $faltantes[] = "{$item->nombre_producto}: llevamos ".self::libras($item->gramos_real).' de '.self::libras($item->gramos);
            }
        }

        $texto = $this->hola($pedido)." tu pedido {$pedido->numero} va *en camino*";
        if ($pedido->repartidor) {
            $texto .= ' con '.$pedido->repartidor->nombre;
        }
        if ($pedido->saldo > 0) {
            $texto .= ".\nTotal a pagar: *".Moneda::cop($pedido->saldo).'* (efectivo o transferencia al recibir).';
        } else {
            $texto .= ".\nTu pago ya está confirmado: no tienes que pagar nada al recibir.";
        }
        if ($pedido->pagado_de_mas > 0) {
            $texto .= "\nComo llevamos menos peso, te devolvemos ".Moneda::cop($pedido->pagado_de_mas).'.';
        }
        if ($faltantes) {
            $texto .= "\nSolo te cobramos lo que llevamos:\n• ".implode("\n• ", $faltantes);
        }

        return $texto."\nMira tu pedido aquí: ".$pedido->link_cliente;
    }

    /** 900 g → "1,8 lb". */
    public static function libras(int $gramos): string
    {
        $libras = round($gramos / 500, 2);

        return rtrim(rtrim(number_format($libras, 2, ',', '.'), '0'), ',').' lb';
    }

    public function link(Pedido $pedido, string $mensaje): ?string
    {
        $pedido->loadMissing('cliente');

        return $this->notificaciones->linkWhatsapp($pedido->cliente?->telefono, $mensaje);
    }
}
