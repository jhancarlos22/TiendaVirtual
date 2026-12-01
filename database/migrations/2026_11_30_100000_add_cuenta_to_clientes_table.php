<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cuenta de la tienda pública: el cliente puede crear una contraseña para ver sus pedidos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('password')->nullable()->after('notas');
            $table->rememberToken()->after('password');
            $table->timestamp('ultimo_acceso')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn(['password', 'remember_token', 'ultimo_acceso']);
        });
    }
};
