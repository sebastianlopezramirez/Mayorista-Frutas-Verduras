<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 001 · T14 (RF-15): marca los productos de ejemplo que trae la instalación,
 * para que el dueño los pueda borrar todos de una vez antes de lanzar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('es_ejemplo')->default(false)->after('activo');
        });
    }

    public function down(): void
    {
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('es_ejemplo'));
    }
};
