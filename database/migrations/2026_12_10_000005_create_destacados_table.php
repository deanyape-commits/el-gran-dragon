<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Platos estrella que se muestran en la portada (máximo 3)
        Schema::create('destacados', function (Blueprint $table) {
            $table->id();
            $table->string('imagen');
            $table->string('imagen_posicion')->default('50% 50%');
            $table->string('titulo');
            $table->string('etiqueta')->nullable();           // "Plato estrella", "El más pedido"
            $table->foreignId('plato_id')->nullable()->constrained('platos')->nullOnDelete();
            $table->boolean('activo')->default(true);
            $table->unsignedTinyInteger('orden')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destacados');
    }
};
