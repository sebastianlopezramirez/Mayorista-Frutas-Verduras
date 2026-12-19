<?php

namespace App\Services;

use App\Models\Cliente;

/**
 * Spec 001 · RF-16: el celular identifica al cliente.
 * Si el celular ya existe no se crea otro cliente: se usa el que ya está,
 * con todo su historial de pedidos.
 */
class ClienteService
{
    /**
     * @return array{0: Cliente, 1: bool} el cliente y si es nuevo
     */
    public function registrarORecuperar(array $datos): array
    {
        $existente = Cliente::where('telefono', $datos['telefono'])->first();

        if ($existente) {
            return [$existente, false];
        }

        return [Cliente::create($datos), true];
    }
}
