<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ✅ Tabla de categorías
        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre')->unique();
            $table->timestamps();
        });

        // ✅ Agregar columna categoria_id a libros
        Schema::table('libros', function (Blueprint $table) {
            $table->foreignId('categoria_id')
                ->nullable()
                ->after('grado_nivel')
                ->constrained('categorias')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('libros', function (Blueprint $table) {
            $table->dropConstrainedForeignId('categoria_id');
        });

        Schema::dropIfExists('categorias');
    }
};
