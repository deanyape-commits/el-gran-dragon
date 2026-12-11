<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            // lista: panel normal · cajas: cada plato en su caja "INCLUYE" · ancho: ocupa todo el ancho en 2 columnas
            $table->string('estilo')->default('lista')->after('nombre');
        });

        // Igual que la carta impresa
        DB::table('categorias')->where('nombre', 'Mostritos')->update(['estilo' => 'cajas']);
        DB::table('categorias')->where('nombre', 'Parrillas')->update(['estilo' => 'ancho']);
    }

    public function down(): void
    {
        Schema::table('categorias', function (Blueprint $table) {
            $table->dropColumn('estilo');
        });
    }
};
