<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 001 · T11 (RF-11): los productos se piden en "pasos" de peso.
 * - productos.paso_gramos: cuánto pesa un paso. Por defecto 1 libra = 500 g.
 * - pedido_items.gramos: peso total pedido (cantidad de pasos × paso_gramos).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedInteger('paso_gramos')->default(500)->after('unidad');
        });

        Schema::table('pedido_items', function (Blueprint $table) {
            $table->unsignedInteger('gramos')->nullable()->after('cantidad');
        });
    }

    public function down(): void
    {
        Schema::table('pedido_items', fn (Blueprint $table) => $table->dropColumn('gramos'));
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('paso_gramos'));
    }
};
