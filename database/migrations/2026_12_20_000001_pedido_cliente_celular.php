<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 002 · T1: el cliente pide desde el celular.
 * - productos.precio_unidad (RF-7): opcional; null = solo por libra.
 * - pedido_items.forma (RF-8): libra o unidad.
 * - pedidos: sin operador (user_id null), origen, "Fuera de plazo", franja y datos de entrega (RF-13, 16, 21).
 * - clientes.frecuencia (RF-19).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedInteger('precio_unidad')->nullable()->after('precio');
        });

        Schema::table('pedido_items', function (Blueprint $table) {
            $table->enum('forma', ['libra', 'unidad'])->default('libra')->after('nombre_producto');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->enum('origen', ['admin', 'cliente'])->default('admin')->after('user_id');
            $table->boolean('fuera_de_plazo')->default(false)->after('origen');
            $table->string('franja', 20)->nullable()->after('fecha_programada');
            $table->string('quien_recibe', 100)->nullable()->after('franja');
            $table->string('donde_dejar', 150)->nullable()->after('quien_recibe');
        });

        Schema::table('clientes', function (Blueprint $table) {
            $table->enum('frecuencia', ['semanal', 'quincenal', 'mensual'])->nullable()->after('tipo');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', fn (Blueprint $table) => $table->dropColumn('frecuencia'));
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['origen', 'fuera_de_plazo', 'franja', 'quien_recibe', 'donde_dejar']);
        });
        Schema::table('pedido_items', fn (Blueprint $table) => $table->dropColumn('forma'));
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('precio_unidad'));
        // user_id se deja nullable: volver a NOT NULL fallaría si ya hay pedidos de clientes.
    }
};
