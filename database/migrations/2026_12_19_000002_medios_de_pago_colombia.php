<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 001 · RF-5: únicos medios de pago efectivo, transferencia y Wompi.
 * Datos viejos: yape/plin → transferencia; tarjeta/otro → efectivo.
 */
return new class extends Migration
{
    private const NUEVOS = ['efectivo', 'transferencia', 'wompi'];

    private const VIEJOS = ['efectivo', 'tarjeta', 'transferencia', 'yape', 'plin', 'otro'];

    public function up(): void
    {
        // 1. Ampliar temporalmente para poder pasar los datos viejos sin perder filas.
        $this->cambiarEnums(array_values(array_unique([...self::VIEJOS, ...self::NUEVOS])));

        foreach (['pagos' => 'metodo', 'pedidos' => 'tipo_pago'] as $tabla => $columna) {
            DB::table($tabla)->whereIn($columna, ['yape', 'plin'])->update([$columna => 'transferencia']);
            DB::table($tabla)->whereIn($columna, ['tarjeta', 'otro'])->update([$columna => 'efectivo']);
        }

        // 2. Dejar solo los medios de Colombia.
        $this->cambiarEnums(self::NUEVOS);
    }

    public function down(): void
    {
        $this->cambiarEnums(array_values(array_unique([...self::VIEJOS, ...self::NUEVOS])));
        DB::table('pagos')->where('metodo', 'wompi')->update(['metodo' => 'tarjeta']);
        DB::table('pedidos')->where('tipo_pago', 'wompi')->update(['tipo_pago' => 'tarjeta']);
        $this->cambiarEnums(self::VIEJOS);
    }

    private function cambiarEnums(array $valores): void
    {
        Schema::table('pagos', fn (Blueprint $t) => $t->enum('metodo', $valores)->default('efectivo')->change());
        Schema::table('pedidos', fn (Blueprint $t) => $t->enum('tipo_pago', $valores)->default('efectivo')->change());
    }
};
