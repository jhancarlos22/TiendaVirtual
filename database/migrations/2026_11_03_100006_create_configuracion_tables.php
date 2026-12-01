<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo CONFIGURACIÓN: ajustes generales, monedas, plataformas, plantillas de correo y tareas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 100)->unique();
            $table->text('valor')->nullable();
            $table->timestamps();
        });

        Schema::create('monedas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 3)->unique();
            $table->string('nombre', 60);
            $table->string('simbolo', 6);
            $table->decimal('tipo_cambio', 10, 4)->default(1); // respecto a la moneda principal
            $table->boolean('principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('plataformas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique(); // Tienda web, WhatsApp, Instagram, Tienda física...
            $table->string('url')->nullable();
            $table->decimal('comision', 5, 2)->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('plantillas_email', function (Blueprint $table) {
            $table->id();
            $table->string('evento', 40)->unique();
            $table->string('asunto', 150);
            $table->text('cuerpo');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tareas_programadas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('accion', 60);
            $table->unsignedInteger('parametro')->nullable();
            $table->enum('frecuencia', ['cada_hora', 'diaria', 'semanal'])->default('diaria');
            $table->string('hora', 5)->default('03:00');
            $table->unsignedTinyInteger('dia_semana')->default(1);
            $table->boolean('activo')->default(true);
            $table->timestamp('ultima_ejecucion')->nullable();
            $table->string('ultimo_resultado')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas_programadas');
        Schema::dropIfExists('plantillas_email');
        Schema::dropIfExists('plataformas');
        Schema::dropIfExists('monedas');
        Schema::dropIfExists('configuraciones');
    }
};
