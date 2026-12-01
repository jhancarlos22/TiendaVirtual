<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo PEDIDOS: estados, pedidos, ítems, historial, transacciones (Pagos) y devoluciones. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estados_pedido', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 60);
            $table->string('slug', 60)->unique();
            $table->string('color', 20)->default('secondary'); // clase de Bootstrap
            $table->unsignedInteger('orden')->default(0);
            $table->boolean('es_inicial')->default(false);  // estado de los pedidos nuevos
            $table->boolean('es_final')->default(false);    // entregado / cancelado
            $table->boolean('devuelve_stock')->default(false); // al pasar a este estado se repone el stock
            $table->boolean('notificar_cliente')->default(false);
            $table->timestamps();
        });

        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('comprobante', 20)->nullable();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->foreignId('estado_pedido_id')->constrained('estados_pedido')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // vendedor
            $table->foreignId('plataforma_id')->nullable()->constrained('plataformas')->nullOnDelete();
            $table->foreignId('metodo_pago_id')->nullable()->constrained('metodos_pago')->nullOnDelete();
            $table->foreignId('cupon_id')->nullable()->constrained('cupones')->nullOnDelete();
            $table->foreignId('tarifa_envio_id')->nullable()->constrained('tarifas_envio')->nullOnDelete();
            $table->foreignId('transportista_id')->nullable()->constrained('transportistas')->nullOnDelete();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('envio', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('direccion_envio')->nullable();
            $table->string('distrito', 60)->nullable();
            $table->string('tracking', 60)->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
        });

        Schema::create('pedido_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
            $table->foreignId('producto_variante_id')->nullable()->constrained('producto_variantes')->nullOnDelete();
            $table->string('descripcion', 255);
            $table->unsignedInteger('cantidad');
            $table->decimal('precio', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });

        Schema::create('pedido_historial', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('estado_pedido_id')->constrained('estados_pedido')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('comentario')->nullable();
            $table->timestamps();
        });

        Schema::create('transacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('metodo_pago_id')->nullable()->constrained('metodos_pago')->nullOnDelete();
            $table->foreignId('pasarela_pago_id')->nullable()->constrained('pasarelas_pago')->nullOnDelete();
            $table->enum('tipo', ['cobro', 'reembolso'])->default('cobro');
            $table->decimal('monto', 10, 2);
            $table->decimal('comision', 10, 2)->default(0);
            $table->enum('estado', ['pendiente', 'aprobada', 'rechazada'])->default('aprobada');
            $table->string('referencia', 100)->nullable(); // n.° de operación
            $table->string('notas')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('devoluciones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos')->nullOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->enum('tipo', ['devolucion', 'reclamo', 'queja']);
            $table->string('motivo', 150);
            $table->text('detalle');
            $table->decimal('monto_reembolso', 10, 2)->default(0);
            $table->boolean('reponer_stock')->default(false);
            $table->enum('estado', ['abierto', 'en_proceso', 'aprobado', 'rechazado', 'cerrado'])->default('abierto');
            $table->text('respuesta')->nullable();
            $table->timestamp('respondido_en')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones');
        Schema::dropIfExists('transacciones');
        Schema::dropIfExists('pedido_historial');
        Schema::dropIfExists('pedido_items');
        Schema::dropIfExists('pedidos');
        Schema::dropIfExists('estados_pedido');
    }
};
