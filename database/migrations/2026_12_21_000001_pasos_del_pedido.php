<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 004 · T1: pasos del pedido.
 * - pedido_pasos (RF-2): una fila por cambio de paso, con quién y por qué.
 * - pedido_items: peso o unidades reales y su subtotal (RF-8, RF-9).
 * - pedidos: total final después del peso real (RF-10) y marca "Fecha propuesta" (RF-6).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedido_pasos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('de', 20)->nullable();
            $table->string('a', 20);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['pedido_id', 'created_at']);
        });

        Schema::table('pedido_items', function (Blueprint $table) {
            $table->unsignedInteger('gramos_real')->nullable()->after('gramos');
            $table->unsignedInteger('cantidad_real')->nullable()->after('gramos_real');
            $table->unsignedInteger('subtotal_real')->nullable()->after('subtotal');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->unsignedInteger('total_final')->nullable()->after('total');
            $table->boolean('fecha_propuesta')->default(false)->after('fuera_de_plazo');
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropColumn(['total_final', 'fecha_propuesta']);
        });

        Schema::table('pedido_items', function (Blueprint $table) {
            $table->dropColumn(['gramos_real', 'cantidad_real', 'subtotal_real']);
        });

        Schema::dropIfExists('pedido_pasos');
    }
};
