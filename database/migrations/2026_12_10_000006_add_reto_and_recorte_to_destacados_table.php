<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('destacados', function (Blueprint $table) {
            // Vincula la foto a un reto: muestra premio, tiempo y botón de reserva
            $table->foreignId('reto_id')->nullable()->after('plato_id')->constrained('retos')->nullOnDelete();
            // La imagen es un recorte sin fondo (PNG transparente): se muestra flotando
            $table->boolean('recorte')->default(false)->after('reto_id');
        });
    }

    public function down(): void
    {
        Schema::table('destacados', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reto_id');
            $table->dropColumn('recorte');
        });
    }
};
