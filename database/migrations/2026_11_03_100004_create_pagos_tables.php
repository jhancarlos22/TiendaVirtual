<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo PAGOS: pasarelas y métodos de pago (las transacciones se crean con los pedidos). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pasarelas_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);               // Culqi, Niubiz, Mercado Pago, PayPal...
            $table->string('proveedor', 40);           // culqi, niubiz, mercadopago, paypal, izipay, otro
            $table->enum('modo', ['prueba', 'produccion'])->default('prueba');
            $table->string('clave_publica')->nullable();
            $table->text('clave_secreta')->nullable(); // se guarda cifrada
            $table->decimal('comision_porcentaje', 5, 2)->default(0);
            $table->decimal('comision_fija', 8, 2)->default(0);
            $table->boolean('activo')->default(false);
            $table->timestamps();
        });

        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->enum('tipo', ['efectivo', 'tarjeta', 'billetera', 'transferencia', 'contra_entrega']);
            $table->foreignId('pasarela_pago_id')->nullable()->constrained('pasarelas_pago')->nullOnDelete();
            $table->text('instrucciones')->nullable();
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metodos_pago');
        Schema::dropIfExists('pasarelas_pago');
    }
};
