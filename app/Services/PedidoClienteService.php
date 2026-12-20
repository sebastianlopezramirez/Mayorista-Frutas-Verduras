<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Zona;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Spec 002 · arma y guarda el pedido que hace el cliente desde el celular.
 * Los precios se toman SIEMPRE de hoy, en el servidor (RF-17); nunca del navegador.
 */
class PedidoClienteService
{
    public function __construct(private PrecioService $precios) {}

    /**
     * Líneas con precio de hoy a partir del carrito de la sesión.
     *
     * @param  array<int, array{producto_id:int, forma:string, cantidad:int}>  $carrito
     * @return array<int, array{producto:Producto, forma:string, cantidad:int, precio_unitario:int, subtotal:int, gramos:?int}>
     */
    public function lineas(array $carrito): array
    {
        $productos = Producto::whereIn('id', array_column($carrito, 'producto_id'))
            ->where('activo', true)->where('disponible', true)->get()->keyBy('id');

        $lineas = [];
        foreach ($carrito as $item) {
            $producto = $productos->get($item['producto_id']);
            if (! $producto || ($item['forma'] === 'unidad' && ! $producto->precio_unidad)) {
                continue;
            }
            $precio = $this->precios->precioCliente($item['forma'] === 'unidad' ? $producto->precio_unidad : $producto->precio);
            $lineas[] = [
                'producto' => $producto,
                'forma' => $item['forma'],
                'cantidad' => $item['cantidad'],
                'precio_unitario' => $precio,
                'subtotal' => $precio * $item['cantidad'],
                'gramos' => $item['forma'] === 'libra' ? $item['cantidad'] * ($producto->paso_gramos ?: 500) : null,
            ];
        }

        return $lineas;
    }

    /** Domicilio de la zona del piloto (Envigado) o el valor base de Configuración. */
    public function domicilio(): int
    {
        return (int) (Zona::where('activo', true)->orderBy('id')->value('costo_delivery')
            ?? Configuracion::obtener('delivery_costo_base', 0));
    }

    /** RF-20: ¿ya tiene un pedido no cancelado para esa fecha? */
    public function yaTienePedido(Cliente $cliente, string $fecha): bool
    {
        return Pedido::where('cliente_id', $cliente->id)
            ->whereDate('fecha_programada', $fecha)
            ->where('estado', '!=', 'cancelado')
            ->exists();
    }

    /**
     * RF-16: crea el pedido Pendiente, hecho por el cliente, sin operador.
     *
     * @param  array{fecha:string, franja:string, tipo_pago:string, quien_recibe:?string, donde_dejar:?string, notas:?string, frecuencia:?string}  $entrega
     */
    public function confirmar(Cliente $cliente, array $carrito, array $entrega, string $direccion, bool $fueraDePlazo = false): Pedido
    {
        $lineas = $this->lineas($carrito);
        if ($lineas === []) {
            throw ValidationException::withMessages(['items' => 'Tu pedido quedó vacío: los productos ya no están disponibles.']);
        }
        if ($this->yaTienePedido($cliente, $entrega['fecha'])) {
            throw ValidationException::withMessages(['fecha' => 'Ya tienes un pedido para esa fecha.']);
        }

        return DB::transaction(function () use ($cliente, $lineas, $entrega, $direccion, $fueraDePlazo) {
            $domicilio = $this->domicilio();
            $subtotal = array_sum(array_column($lineas, 'subtotal'));

            $pedido = Pedido::create([
                'numero' => Pedido::generarNumero(),
                'cliente_id' => $cliente->id,
                'user_id' => null,
                'origen' => 'cliente',
                'fuera_de_plazo' => $fueraDePlazo,
                'direccion_entrega' => $direccion,
                'estado' => 'pendiente',
                'tipo_pago' => $entrega['tipo_pago'],
                'estado_pago' => 'pendiente',
                'subtotal' => $subtotal,
                'costo_delivery' => $domicilio,
                'descuento' => 0,
                'total' => $this->precios->totalPedido($lineas, $domicilio),
                'notas' => $entrega['notas'] ?? null,
                'fecha_programada' => $entrega['fecha'],
                'franja' => $entrega['franja'],
                'quien_recibe' => $entrega['quien_recibe'] ?? null,
                'donde_dejar' => $entrega['donde_dejar'] ?? null,
            ]);

            foreach ($lineas as $linea) {
                $pedido->items()->create([
                    'producto_id' => $linea['producto']->id,
                    'nombre_producto' => $linea['producto']->nombre,
                    'forma' => $linea['forma'],
                    'precio_unitario' => $linea['precio_unitario'],
                    'cantidad' => $linea['cantidad'],
                    'gramos' => $linea['gramos'],
                    'subtotal' => $linea['subtotal'],
                ]);
            }

            if (! empty($entrega['frecuencia'])) {
                $cliente->update(['frecuencia' => $entrega['frecuencia']]);
            }

            return $pedido;
        });
    }
}
