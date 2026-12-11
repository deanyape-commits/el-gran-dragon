<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reclamos', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();                  // 2026-000001
            $table->string('tipo');                              // reclamo | queja
            $table->string('nombres');
            $table->string('apellidos');
            $table->string('tipo_documento');
            $table->string('numero_documento', 20);
            $table->string('domicilio');
            $table->string('telefono', 20);
            $table->string('email');
            $table->boolean('es_menor')->default(false);
            $table->string('apoderado_nombre')->nullable();
            $table->string('apoderado_documento', 20)->nullable();
            $table->string('bien_tipo');                         // producto | servicio
            $table->decimal('monto_reclamado', 10, 2)->nullable();
            $table->string('bien_descripcion');
            $table->text('detalle');
            $table->text('pedido');
            $table->text('respuesta')->nullable();
            $table->timestamp('respondido_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ajustes', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->text('valor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ajustes');
        Schema::dropIfExists('reclamos');
    }
};
