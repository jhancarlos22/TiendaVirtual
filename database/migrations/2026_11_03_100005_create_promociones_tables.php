<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Módulo PROMOCIONES: cupones, descuentos y banners. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cupones', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();
            $table->enum('tipo', ['porcentaje', 'monto'])->default('porcentaje');
            $table->decimal('valor', 10, 2);
            $table->decimal('minimo_compra', 10, 2)->default(0);
            $table->unsignedInteger('usos_maximos')->nullable();
            $table->unsignedInteger('usos')->default(0);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('descuentos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->enum('tipo', ['porcentaje', 'monto'])->default('porcentaje');
            $table->decimal('valor', 10, 2);
            $table->enum('aplica_a', ['todos', 'categoria', 'producto'])->default('todos');
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->cascadeOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained('productos')->cascadeOnDelete();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 120);
            $table->string('subtitulo', 200)->nullable();
            $table->string('imagen');
            $table->string('enlace')->nullable();
            $table->enum('ubicacion', ['principal', 'secundario', 'categoria', 'popup'])->default('principal');
            $table->unsignedInteger('orden')->default(0);
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
        Schema::dropIfExists('descuentos');
        Schema::dropIfExists('cupones');
    }
};
