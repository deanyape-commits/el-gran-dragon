<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Videos de los ganadores para el Salón de la Fama
        Schema::create('videos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');                       // ej. "Miguel P. vence la Hamburguesa Extrema"
            $table->string('detalle')->nullable();          // ej. "Tiempo: 9:41"
            $table->foreignId('reto_id')->nullable()->constrained('retos')->nullOnDelete();
            $table->string('tipo');                         // archivo | youtube
            $table->string('archivo')->nullable();          // ruta en el disco público
            $table->string('youtube_id', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('videos');
    }
};
