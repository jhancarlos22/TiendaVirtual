<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo ENVÍOS: zonas, transportistas y tarifas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zonas_envio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('departamento', 60)->nullable();
            $table->text('distritos')->nullable(); // lista separada por comas
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('transportistas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('ruc', 11)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('url_seguimiento')->nullable(); // usar {tracking} como comodín
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tarifas_envio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zona_envio_id')->constrained('zonas_envio')->cascadeOnDelete();
            $table->foreignId('transportista_id')->nullable()->constrained('transportistas')->nullOnDelete();
            $table->string('nombre', 100); // Estándar, Express...
            $table->decimal('precio', 10, 2);
            $table->decimal('gratis_desde', 10, 2)->nullable();
            $table->unsignedSmallInteger('dias_min')->default(1);
            $table->unsignedSmallInteger('dias_max')->default(3);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarifas_envio');
        Schema::dropIfExists('transportistas');
        Schema::dropIfExists('zonas_envio');
    }
};
