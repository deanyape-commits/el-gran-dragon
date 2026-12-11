<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->string('modalidad')->default('individual'); // individual | pareja | grupal
            $table->string('etiqueta')->nullable();             // texto corto sobre la foto
            $table->string('participantes')->default('1');
            $table->string('tiempo');                            // "10 a 12 min"
            $table->decimal('inscripcion', 8, 2);
            $table->decimal('adelanto', 8, 2);
            $table->decimal('premio', 10, 2);
            $table->text('descripcion')->nullable();
            $table->text('reglas')->nullable();
            $table->json('dias');                                // días de la semana (0=dom ... 6=sáb)
            $table->string('imagen')->nullable();
            $table->string('imagen_posicion')->default('50% 50%');
            $table->boolean('activo')->default(true);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('reservas', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('codigo')->nullable()->unique();
            $table->foreignId('reto_id')->constrained('retos')->restrictOnDelete();
            $table->string('nombres');
            $table->string('apellidos');
            $table->string('celular', 15);
            $table->string('dni', 12)->nullable();
            $table->date('fecha');
            $table->string('hora', 5);                           // "14:00"
            $table->decimal('monto_total', 8, 2);
            $table->decimal('adelanto', 8, 2);
            $table->string('comprobante');                       // ruta en disco privado
            $table->string('estado')->default('pendiente');      // pendiente | confirmada | rechazada | completada | no_asistio
            $table->string('resultado')->nullable();             // gano | perdio
            $table->string('tiempo_logrado')->nullable();
            $table->text('nota_admin')->nullable();
            $table->boolean('acepta_bases')->default(false);
            $table->boolean('acepta_privacidad')->default(false);
            $table->timestamp('confirmada_at')->nullable();
            $table->timestamps();

            $table->index(['fecha', 'hora']);
            $table->index('estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservas');
        Schema::dropIfExists('retos');
    }
};
