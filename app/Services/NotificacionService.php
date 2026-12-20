<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificacionService
{
    /**
     * Notifica un cambio de estado al cliente vía email.
     * Devuelve el link wa.me listo para que un operador lo envíe por WhatsApp.
     */
    public function cambioEstadoPedido(Pedido $pedido): array
    {
        $pedido->loadMissing('cliente');
        $cliente = $pedido->cliente;
        $mensaje = $this->construirMensaje($pedido);

        // Email — solo si el cliente tiene email y la configuración lo permite
        if ($cliente && $cliente->email && Configuracion::obtener('notif_email', '1') == '1') {
            try {
                Mail::raw($mensaje, function ($m) use ($cliente, $pedido) {
                    $m->to($cliente->email)
                        ->subject("Pedido {$pedido->numero} — ".ucfirst(str_replace('_', ' ', $pedido->estado)));
                });
            } catch (\Throwable $e) {
                Log::warning('Error enviando mail: '.$e->getMessage());
            }
        }

        return [
            'mensaje' => $mensaje,
            'whatsapp' => $this->linkWhatsapp($cliente?->telefono, $mensaje),
        ];
    }

    /**
     * Mensaje plantilla por estado.
     */
    public function construirMensaje(Pedido $pedido): string
    {
        $empresa = Configuracion::obtener('empresa_nombre', 'Delivery');
        $nombre = $pedido->cliente->nombre ?? 'estimado cliente';

        return match ($pedido->estado) {
            'confirmado' => "Hola {$nombre}, tu pedido *{$pedido->numero}* fue *confirmado*. Total: ".Moneda::cop($pedido->total).". ¡Lo estamos preparando! — {$empresa}",
            'preparando' => "Hola {$nombre}, estamos preparando tu pedido *{$pedido->numero}*. Pronto saldrá hacia ti. — {$empresa}",
            'listo' => "Tu pedido *{$pedido->numero}* está listo y será asignado al repartidor. — {$empresa}",
            'en_camino' => "¡Tu pedido *{$pedido->numero}* va en camino! 🛵 ".($pedido->repartidor ? "Repartidor: {$pedido->repartidor->nombre}." : '').
                             ($pedido->repartidor && $pedido->repartidor->telefono ? " Tel: {$pedido->repartidor->telefono}." : '')." — {$empresa}",
            'entregado' => "¡Pedido *{$pedido->numero}* entregado! Gracias por tu compra, {$nombre}. Cuéntanos qué tal tu experiencia. — {$empresa}",
            'cancelado' => "Tu pedido *{$pedido->numero}* fue cancelado. ".($pedido->motivo_cancelacion ? "Motivo: {$pedido->motivo_cancelacion}." : '')." — {$empresa}",
            default => "Tu pedido *{$pedido->numero}* tiene un nuevo estado: ".ucfirst($pedido->estado).". — {$empresa}",
        };
    }

    /**
     * Spec 001 · RF-10: texto del "Comprobante de pedido" para compartir por WhatsApp.
     * No es factura electrónica: es el resumen de lo que pidió y cuánto paga.
     */
    public function mensajeComprobante(Pedido $pedido): string
    {
        $pedido->loadMissing(['cliente', 'items']);
        $empresa = Configuracion::obtener('empresa_nombre', 'Delivery');

        $lineas = ["*Comprobante de pedido {$pedido->numero}* — {$empresa}"];
        $lineas[] = 'Fecha: '.$pedido->created_at->format('d/m/Y');
        $lineas[] = '';
        foreach ($pedido->items as $item) {
            $lineas[] = "• {$item->nombre_producto}: {$item->cantidad_texto} × ".Moneda::cop($item->precio_unitario).$item->sufijo_precio.' = '.Moneda::cop($item->subtotal);
        }
        $lineas[] = '';
        $lineas[] = 'Productos: '.Moneda::cop($pedido->subtotal);
        $lineas[] = 'Domicilio: '.Moneda::cop($pedido->costo_delivery);
        if ($pedido->descuento > 0) {
            $lineas[] = 'Descuento: −'.Moneda::cop($pedido->descuento);
        }
        $lineas[] = '*Total: '.Moneda::cop($pedido->total).'*';
        $lineas[] = 'Pago: '.(Pago::METODOS[$pedido->tipo_pago] ?? $pedido->tipo_pago);

        return implode("\n", $lineas);
    }

    public function linkComprobante(Pedido $pedido): ?string
    {
        $pedido->loadMissing('cliente');

        return $this->linkWhatsapp($pedido->cliente?->telefono, $this->mensajeComprobante($pedido));
    }

    /**
     * Construye link wa.me con el mensaje urlencodeado.
     */
    public function linkWhatsapp(?string $telefono, string $mensaje): ?string
    {
        if (! $telefono) {
            return null;
        }
        $tel = preg_replace('/\D/', '', $telefono);
        if (strlen($tel) < 9) {
            return null;
        }
        // Celular colombiano: 10 dígitos que empiezan por 3 → se antepone el código +57.
        if (strlen($tel) === 10 && str_starts_with($tel, '3')) {
            $tel = '57'.$tel;
        }
        if (! preg_match('/^573\d{9}$/', $tel)) {
            return null;
        }

        return 'https://wa.me/'.$tel.'?text='.rawurlencode($mensaje);
    }
}
