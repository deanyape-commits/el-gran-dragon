<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            // Autoriza mostrar su nombre en el Salón de la Fama si gana
            $table->boolean('acepta_publicar')->default(false)->after('acepta_privacidad');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn('acepta_publicar');
        });
    }
};
