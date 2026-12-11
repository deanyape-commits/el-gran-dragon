<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->timestamp('saldo_pagado_at')->nullable()->after('confirmada_at');
            $table->string('saldo_metodo')->nullable()->after('saldo_pagado_at'); // efectivo | yape | plin | tarjeta
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn(['saldo_pagado_at', 'saldo_metodo']);
        });
    }
};
