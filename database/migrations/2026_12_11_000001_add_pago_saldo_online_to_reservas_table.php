<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** El cliente paga el 50% restante desde la web: comprobante del saldo y su verificación. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->string('saldo_comprobante')->nullable()->after('saldo_metodo');
            $table->timestamp('saldo_reportado_at')->nullable()->after('saldo_comprobante');
            $table->string('saldo_rechazo', 300)->nullable()->after('saldo_reportado_at');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn(['saldo_comprobante', 'saldo_reportado_at', 'saldo_rechazo']);
        });
    }
};
