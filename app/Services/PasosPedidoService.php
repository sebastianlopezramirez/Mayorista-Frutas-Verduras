<?php

namespace App\Services;

use App\Models\Entrega;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoPaso;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Spec 004 · única puerta para cambiar el paso de un pedido.
 *
 * Camino corto (P1 b): Pendiente → Confirmado → En camino → Entregado,
 * Cancelado desde Pendiente o Confirmado, y En camino → Confirmado solo
 * cuando el repartidor no pudo entregar (RF-14).
 */
class PasosPedidoService
{
    /** Saltos permitidos: estado actual => estados a los que puede pasar. */
    public const PASOS = [
        'pendiente' => ['confirmado', 'cancelado'],
        'confirmado' => ['en_camino', 'cancelado'],
        'en_camino' => ['entregado', 'confirmado'],
        'entregado' => [],
        'cancelado' => [],
    ];

    /** Nombres en pantalla de los pasos. */
    public const NOMBRES = [
        'pendiente' => 'Pendiente',
        'confirmado' => 'Confirmado',
        'en_camino' => 'En camino',
        'entregado' => 'Entregado',
        'cancelado' => 'Cancelado',
    ];

    /**
     * Estados viejos del CRM ("En preparación", "Listo") cuentan como Confirmado.
     */
    public function pasoActual(Pedido $pedido): string
    {
        return in_array($pedido->estado, ['preparando', 'listo'], true) ? 'confirmado' : $pedido->estado;
    }

    public function puede(Pedido $pedido, string $a): bool
    {
        return in_array($a, self::PASOS[$this->pasoActual($pedido)] ?? [], true);
    }

    /**
     * RF-1 y RF-2: cambia el paso solo si el salto está permitido y deja la fila
     * en la línea de tiempo. $cambios son columnas extra del pedido que se guardan
     * en la misma transacción.
     */
    public function cambiar(Pedido $pedido, string $a, ?User $usuario = null, ?string $motivo = null, array $cambios = [], ?string $autor = null): Pedido
    {
        if (! $this->puede($pedido, $a)) {
            throw ValidationException::withMessages([
                'estado' => 'Paso no permitido: de '.(self::NOMBRES[$this->pasoActual($pedido)] ?? $pedido->estado)
                    .' no se puede pasar a '.(self::NOMBRES[$a] ?? $a).'.',
            ]);
        }

        return DB::transaction(function () use ($pedido, $a, $usuario, $motivo, $cambios, $autor) {
            $de = $pedido->estado;

            $datos = $cambios + ['estado' => $a];
            if ($a === 'cancelado' && $motivo && ! array_key_exists('motivo_cancelacion', $cambios)) {
                $datos['motivo_cancelacion'] = $motivo;
            }
            $pedido->update($datos);

            PedidoPaso::create([
                'pedido_id' => $pedido->id,
                'de' => $de,
                'a' => $a,
                'user_id' => $usuario?->id,
                'autor' => $autor,
                'motivo' => $motivo,
            ]);

            return $pedido;
        });
    }

    /** Cancelar desde Pendiente o Confirmado (RF-1). */
    public function cancelar(Pedido $pedido, ?User $usuario, ?string $motivo = null): Pedido
    {
        return $this->cambiar($pedido, 'cancelado', $usuario, $motivo);
    }

    /**
     * RF-3: confirma un pedido Pendiente. Si el coordinador cambia la fecha o la franja,
     * deben ser válidas del ciclo y el cliente no debe tener otro pedido ese día.
     */
    public function confirmar(Pedido $pedido, ?User $usuario, ?string $fecha = null, ?string $franja = null): Pedido
    {
        $fechaActual = $pedido->fecha_programada?->toDateString();
        $fecha = $fecha ?: $fechaActual;
        $franja = $franja ?: $pedido->franja;

        // Un pedido del admin sin fecha se confirma sin revisar el ciclo.
        if ($fecha !== null && ($fecha !== $fechaActual || $franja !== $pedido->franja)) {
            $this->validarFechaDelCiclo($pedido, $fecha, $franja);
        }

        $motivo = $fecha !== $fechaActual || $franja !== $pedido->franja
            ? 'Fecha o franja cambiada a '.MensajesPedido::fechaLarga($fecha)." · {$franja}"
            : null;

        return $this->confirmarCon($pedido, $usuario, $fecha, $franja, $motivo);
    }

    /** RF-5: "Aceptar" un "Olvidé": se confirma con la fecha que pidió el cliente, aunque esté fuera del ciclo. */
    public function aceptarOlvide(Pedido $pedido, ?User $usuario): Pedido
    {
        $this->exigirFueraDePlazo($pedido);

        return $this->confirmarCon($pedido, $usuario, $pedido->fecha_programada?->toDateString(), $pedido->franja, 'Olvidé: aceptado con la fecha que pidió el cliente');
    }

    /**
     * RF-6: propone otra fecha (válida del ciclo). El pedido sigue Pendiente con la marca
     * "Fecha propuesta"; se confirma normal cuando el cliente acepte por WhatsApp.
     * Devuelve la fecha que el cliente había pedido, para el mensaje.
     */
    public function proponerFecha(Pedido $pedido, ?User $usuario, string $fecha, string $franja): string
    {
        $this->exigirFueraDePlazo($pedido);
        $this->validarFechaDelCiclo($pedido, $fecha, $franja);

        $original = $pedido->fecha_programada?->toDateString();

        DB::transaction(function () use ($pedido, $usuario, $fecha, $franja) {
            $pedido->update(['fecha_programada' => $fecha, 'franja' => $franja, 'fecha_propuesta' => true]);
            PedidoPaso::create([
                'pedido_id' => $pedido->id, 'de' => 'pendiente', 'a' => 'pendiente', 'user_id' => $usuario?->id,
                'motivo' => 'Fecha propuesta: '.MensajesPedido::fechaLarga($fecha)." · {$franja}",
            ]);
        });

        return (string) $original;
    }

    /** RF-7: rechaza un "Olvidé" con motivo obligatorio (queda Cancelado). */
    public function rechazar(Pedido $pedido, ?User $usuario, string $motivo): Pedido
    {
        $this->exigirFueraDePlazo($pedido);

        return $this->cambiar($pedido, 'cancelado', $usuario, 'Olvidé rechazado: '.$motivo, ['motivo_cancelacion' => $motivo]);
    }

    private function confirmarCon(Pedido $pedido, ?User $usuario, ?string $fecha, ?string $franja, ?string $motivo, ?string $autor = null, array $extra = []): Pedido
    {
        $this->cambiar($pedido, 'confirmado', $usuario, $motivo, $extra + [
            'fecha_programada' => $fecha, 'franja' => $franja, 'fecha_propuesta' => false,
        ], $autor);

        // Igual que antes (CRM): el inventario se descuenta al confirmar.
        $pedido->load('items.producto');
        StockService::descontarPedido($pedido);

        return $pedido;
    }

    /*
     * Spec 005 · respuestas del cliente desde "Mi pedido". Pasan por la misma puerta,
     * quedan en la línea de tiempo con autor "cliente" y avisan al coordinador (RF-14, RF-15).
     */

    /** RF-10: "Me sirve": confirma con la fecha que propuso el coordinador. */
    public function clienteAcepta(Pedido $pedido): Pedido
    {
        $this->exigirFechaPropuesta($pedido);
        $fecha = $pedido->fecha_programada?->toDateString();
        $this->exigirSinOtroPedido($pedido, $fecha);

        return $this->confirmarCon(
            $pedido, null, $fecha, $pedido->franja,
            'El cliente aceptó la fecha '.MensajesPedido::fechaLarga($fecha)." · {$pedido->franja}",
            'cliente', ['aviso_cliente' => 'El cliente aceptó la fecha propuesta'],
        );
    }

    /** RF-11: "Prefiero otra fecha": queda Pendiente con la fecha que escogió y el coordinador decide. */
    public function clientePideOtraFecha(Pedido $pedido, string $fecha, string $franja): Pedido
    {
        $this->exigirFechaPropuesta($pedido);
        $this->validarFechaDelCiclo($pedido, $fecha, $franja);

        DB::transaction(function () use ($pedido, $fecha, $franja) {
            $pedido->update([
                'fecha_programada' => $fecha, 'franja' => $franja, 'fecha_propuesta' => false,
                'aviso_cliente' => 'El cliente pidió otra fecha',
            ]);
            PedidoPaso::create([
                'pedido_id' => $pedido->id, 'de' => 'pendiente', 'a' => 'pendiente', 'autor' => 'cliente',
                'motivo' => 'El cliente pidió otra fecha: '.MensajesPedido::fechaLarga($fecha)." · {$franja}",
            ]);
        });

        return $pedido;
    }

    /** RF-12: el cliente cancela hasta las 11:59 p. m. del día anterior, Pendiente o Confirmado. */
    public function puedeCancelarCliente(Pedido $pedido): bool
    {
        $fecha = $pedido->fecha_programada?->toDateString();

        return $fecha !== null
            && in_array($this->pasoActual($pedido), ['pendiente', 'confirmado'], true)
            && CalendarioService::desdeConfiguracion()->puedeCancelar($fecha, $this->pasoActual($pedido), now());
    }

    public function clienteCancela(Pedido $pedido, ?string $motivo = null): Pedido
    {
        if (! $this->puedeCancelarCliente($pedido)) {
            throw ValidationException::withMessages(['estado' => 'Para cambios escríbenos por WhatsApp.']);
        }

        $texto = 'Cancelado por el cliente'.($motivo ? ': '.$motivo : '');

        return $this->cambiar($pedido, 'cancelado', null, $texto, [
            'motivo_cancelacion' => $texto, 'aviso_cliente' => 'El cliente canceló el pedido',
        ], 'cliente');
    }

    private function exigirFechaPropuesta(Pedido $pedido): void
    {
        if ($pedido->estado !== 'pendiente' || ! $pedido->fecha_propuesta) {
            throw ValidationException::withMessages(['estado' => 'Este pedido cambió, revisa cómo va.']);
        }
    }

    private function exigirFueraDePlazo(Pedido $pedido): void
    {
        if (! $pedido->fuera_de_plazo || $pedido->estado !== 'pendiente') {
            throw ValidationException::withMessages(['estado' => 'Esta respuesta es solo para pedidos "Fuera de plazo" pendientes.']);
        }
    }

    private function validarFechaDelCiclo(Pedido $pedido, ?string $fecha, ?string $franja): void
    {
        $calendario = CalendarioService::desdeConfiguracion();

        if (! $fecha || ! $franja || ! $calendario->esFechaValida($fecha, $franja, Carbon::now('America/Bogota'))) {
            throw ValidationException::withMessages(['fecha' => 'Esa fecha o franja no está en el ciclo de entregas.']);
        }

        $this->exigirSinOtroPedido($pedido, $fecha);
    }

    /** Spec 002 · RF-20: un pedido no cancelado por cliente y por fecha. */
    private function exigirSinOtroPedido(Pedido $pedido, ?string $fecha): void
    {
        if (! $fecha) {
            return;
        }

        $otro = Pedido::where('cliente_id', $pedido->cliente_id)
            ->whereKeyNot($pedido->id)
            ->whereDate('fecha_programada', $fecha)
            ->where('estado', '!=', 'cancelado')
            ->first();

        if ($otro) {
            throw ValidationException::withMessages(['fecha' => "El cliente ya tiene el pedido {$otro->numero} para ese día."]);
        }
    }

    /**
     * RF-8 a RF-11: anota el peso real (gramos) o las unidades reales de cada producto,
     * recalcula el total y despacha con el repartidor. Si el pedido vuelve después de
     * "No se pudo entregar", no se vuelve a pedir el peso ($reales puede venir vacío).
     *
     * @param  array<int, int>  $reales  item_id => gramos (libra) o unidades (unidad)
     */
    public function despachar(Pedido $pedido, ?User $usuario, array $reales, int $repartidorId): Pedido
    {
        if ($this->pasoActual($pedido) !== 'confirmado') {
            throw ValidationException::withMessages(['estado' => 'Solo se despacha un pedido Confirmado.']);
        }

        $repartidor = Repartidor::where('activo', true)->find($repartidorId);
        if (! $repartidor) {
            throw ValidationException::withMessages(['repartidor_id' => 'Escoge un repartidor activo.']);
        }

        $pedido->load('items');
        $yaPesado = $pedido->total_final !== null;
        $pesoReal = app(PesoRealService::class);

        return DB::transaction(function () use ($pedido, $usuario, $reales, $repartidor, $yaPesado, $pesoReal) {
            if (! $yaPesado) {
                foreach ($pedido->items as $item) {
                    if (! array_key_exists($item->id, $reales) || $reales[$item->id] === null || $reales[$item->id] === '') {
                        throw ValidationException::withMessages(["reales.{$item->id}" => "Falta el valor real de {$item->nombre_producto}."]);
                    }
                    $real = (int) $reales[$item->id];
                    $item->fill([
                        $item->forma === 'unidad' ? 'cantidad_real' : 'gramos_real' => $real,
                        'subtotal_real' => $pesoReal->subtotalReal($item, $real),
                    ])->save();
                }

                if ((int) $pedido->items->sum('subtotal_real') === 0) {
                    throw ValidationException::withMessages(['reales' => 'No hay nada que despachar: todos los productos quedaron en 0. Cancela el pedido con un motivo.']);
                }
            }

            Entrega::create([
                'pedido_id' => $pedido->id,
                'repartidor_id' => $repartidor->id,
                'asignado_por' => $usuario?->id ?? $pedido->user_id,
                'estado' => 'en_camino',
                'fecha_asignacion' => now(),
                'fecha_recogida' => now(),
            ]);
            $repartidor->update(['estado' => 'ocupado']);

            return $this->cambiar($pedido, 'en_camino', $usuario, 'Repartidor: '.$repartidor->nombre_completo, [
                'repartidor_id' => $repartidor->id,
                'total_final' => $yaPesado ? $pedido->total_final : $pesoReal->totalFinal($pedido),
            ]);
        });
    }

    /**
     * RF-13: el repartidor entregó y cobró, en efectivo o por transferencia.
     * Solo se cobra el saldo: si el coordinador ya confirmó el pago, no se registra otro
     * (prueba de sebastian, 2026-12-21: el pago quedaba doble).
     */
    public function entregarYCobrar(Entrega $entrega, User $usuario, ?string $metodo, ?float $lat = null, ?float $lng = null): Pedido
    {
        $pedido = $entrega->pedido;
        $saldo = $pedido->saldo;

        if ($entrega->estado !== 'en_camino' || $this->pasoActual($pedido) !== 'en_camino') {
            throw ValidationException::withMessages(['estado' => 'Esta entrega no está en camino.']);
        }
        if ($saldo > 0 && ! in_array($metodo, ['efectivo', 'transferencia'], true)) {
            throw ValidationException::withMessages(['metodo' => 'El cobro es en efectivo o por transferencia.']);
        }

        return DB::transaction(function () use ($entrega, $pedido, $usuario, $metodo, $lat, $lng, $saldo) {
            $cambios = ['estado_pago' => 'pagado', 'fecha_entrega' => now()];

            if ($saldo > 0) {
                Pago::create([
                    'pedido_id' => $pedido->id,
                    'registrado_por' => $usuario->id,
                    'metodo' => $metodo,
                    'monto' => $saldo,
                    'estado' => 'completado',
                    'notas' => 'Cobrado al entregar',
                    'fecha_pago' => now(),
                ]);
                $cambios['tipo_pago'] = $metodo;
                $nota = 'Cobrado '.Moneda::cop($saldo).' en '.($metodo === 'efectivo' ? 'efectivo' : 'transferencia');
            } else {
                $nota = 'Entregado · el pago ya estaba confirmado';
            }

            $entrega->update(array_filter([
                'estado' => 'entregado',
                'fecha_entrega_real' => now(),
                'tiempo_minutos' => $entrega->fecha_asignacion?->diffInMinutes(now()),
                'lat_entrega' => $lat,
                'lng_entrega' => $lng,
            ], fn ($v) => $v !== null));

            if ($entrega->repartidor) {
                $entrega->repartidor->update(['estado' => 'disponible']);
                $entrega->repartidor->increment('total_entregas');
            }

            return $this->cambiar($pedido, 'entregado', $usuario, $nota, $cambios);
        });
    }

    /**
     * RF-14: no se pudo entregar. El pedido vuelve a Confirmado (con el peso real ya anotado)
     * para que el coordinador lo despache otra vez o lo cancele.
     */
    public function noEntregado(Entrega $entrega, User $usuario, string $motivo): Pedido
    {
        $pedido = $entrega->pedido;

        if ($entrega->estado !== 'en_camino' || $this->pasoActual($pedido) !== 'en_camino') {
            throw ValidationException::withMessages(['estado' => 'Esta entrega no está en camino.']);
        }

        return DB::transaction(function () use ($entrega, $pedido, $usuario, $motivo) {
            $entrega->update(['estado' => 'fallido', 'observaciones' => $motivo]);
            $entrega->repartidor?->update(['estado' => 'disponible']);

            return $this->cambiar($pedido, 'confirmado', $usuario, 'No se pudo entregar: '.$motivo, ['repartidor_id' => null]);
        });
    }

    /** RF-14 y RF-16: ¿el último intento de entrega falló? (se resalta en el tablero) */
    public function volvioSinEntregar(Pedido $pedido): bool
    {
        $ultimo = $pedido->relationLoaded('pasos') ? $pedido->pasos->last() : $pedido->pasos()->get()->last();

        return $this->pasoActual($pedido) === 'confirmado' && $ultimo && $ultimo->de === 'en_camino';
    }
}
