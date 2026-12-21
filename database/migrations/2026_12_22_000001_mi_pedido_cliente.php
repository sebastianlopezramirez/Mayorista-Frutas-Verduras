<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Spec 005 · Mi pedido: enlace secreto del cliente, aviso de su respuesta y autor en la línea de tiempo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('codigo_cliente', 64)->nullable()->unique()->after('numero');
            $table->string('aviso_cliente', 160)->nullable()->after('fecha_propuesta');
        });

        Schema::table('pedido_pasos', function (Blueprint $table) {
            $table->string('autor', 20)->nullable()->after('user_id');
        });

        // Casos límite: los pedidos de antes de esta spec también reciben su enlace.
        DB::table('pedidos')->whereNull('codigo_cliente')->orderBy('id')->select('id')
            ->each(fn ($fila) => DB::table('pedidos')->where('id', $fila->id)->update(['codigo_cliente' => Str::random(40)]));
    }

    public function down(): void
    {
        Schema::table('pedido_pasos', function (Blueprint $table) {
            $table->dropColumn('autor');
        });

        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropUnique(['codigo_cliente']);
            $table->dropColumn(['codigo_cliente', 'aviso_cliente']);
        });
    }
};
