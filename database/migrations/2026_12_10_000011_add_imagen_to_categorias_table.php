<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // Foto representativa de la categoría en la carta (ej. un pollo a la brasa)
            $table->string('imagen')->nullable()->after('estilo');
            $table->string('imagen_posicion')->default('50% 50%')->after('imagen');
        });
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn(['imagen', 'imagen_posicion']);
        });
    }
};
