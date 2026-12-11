<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platos', function (Blueprint $table) {
            $table->string('grupo')->nullable()->after('categoria_id');              // subtítulo dentro de la pestaña
            $table->string('precio_etiqueta')->nullable()->after('precio');          // ej. "Sin chaufa", "1 L"
            $table->decimal('precio_2', 8, 2)->nullable()->after('precio_etiqueta'); // segundo precio opcional
            $table->string('precio_2_etiqueta')->nullable()->after('precio_2');      // ej. "Con chaufa", "1/2 L"
        });
    }

    public function down(): void
    {
        Schema::table('platos', function (Blueprint $table) {
            $table->dropColumn(['grupo', 'precio_etiqueta', 'precio_2', 'precio_2_etiqueta']);
        });
    }
};
