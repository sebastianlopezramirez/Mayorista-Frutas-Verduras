<?php

namespace Tests\Feature\Pasos;

use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\User;
use App\Services\PedidoClienteService;
use Tests\Feature\Tienda\TiendaTestCase;

/**
 * Spec 004: base de las pruebas de los pasos del pedido.
 * Hereda de la tienda: lunes 2026-12-21 09:00 (Bogotá), tomate $2.900/lb y $600/und, piña $2.500/lb, clienta Marta.
 */
abstract class PasosTestCase extends TiendaTestCase
{
    protected function admin(): User
    {
        return User::role('super-admin')->firstOrFail();
    }

    /** Pedido de Marta desde el celular: 2 lb de tomate + 3 tomates por unidad, miércoles 23 en la mañana. */
    protected function pedidoDeMarta(bool $fueraDePlazo = false, string $fecha = '2026-12-23'): Pedido
    {
        return app(PedidoClienteService::class)->confirmar($this->marta, [
            ['producto_id' => $this->tomate->id, 'forma' => 'libra', 'cantidad' => 2],
            ['producto_id' => $this->tomate->id, 'forma' => 'unidad', 'cantidad' => 3],
        ], [
            'fecha' => $fecha, 'franja' => '08:00-12:00', 'tipo_pago' => 'efectivo',
            'quien_recibe' => null, 'donde_dejar' => null, 'notas' => null,
        ], $this->marta->direccion, $fueraDePlazo);
    }

    protected function repartidorConUsuario(string $dni = '1036999888'): Repartidor
    {
        $usuario = tap(User::factory()->create())->assignRole('repartidor');

        return Repartidor::create([
            'user_id' => $usuario->id, 'nombre' => 'Andrés', 'apellido' => 'Socio', 'dni' => $dni,
            'telefono' => '3015556677', 'tipo_vehiculo' => 'moto', 'estado' => 'disponible', 'activo' => true,
        ]);
    }
}
