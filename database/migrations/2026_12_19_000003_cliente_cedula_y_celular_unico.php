<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 001 · T9: datos del cliente en Colombia.
 * - cédula opcional (6 a 10 dígitos, se valida en el controlador).
 * - el celular identifica al cliente: no se puede repetir.
 * - la ciudad por defecto pasa de Lima a Envigado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('cedula', 10)->nullable()->after('apellido');
            $table->unique('telefono');
            $table->string('ciudad', 80)->nullable()->default('Envigado')->change();
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('ciudad', 80)->nullable()->default('Lima')->change();
            $table->dropUnique(['telefono']);
            $table->dropColumn('cedula');
        });
    }
};
