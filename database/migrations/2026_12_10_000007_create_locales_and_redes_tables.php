<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('direccion');
            $table->string('horario')->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('maps_embed', 1000)->nullable();
            $table->boolean('retos')->default(false);   // aquí se hacen los retos
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        Schema::create('redes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo');                     // facebook, instagram, tiktok, youtube...
            $table->string('url', 500);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();
        });

        // Pasa a las tablas nuevas lo que ya estaba guardado en la configuración
        $a = DB::table('ajustes')->pluck('valor', 'clave');
        $ahora = now();
        $localRetos = (string) ($a['local_retos'] ?? '1');

        $locales = [
            1 => [$a['local_1_nombre'] ?? '', $a['direccion'] ?? '', $a['horario_restaurante'] ?? '', $a['maps_url'] ?? '', $a['maps_embed'] ?? ''],
            2 => [$a['local_2_nombre'] ?? '', $a['direccion_2'] ?? '', $a['horario_restaurante_2'] ?? '', $a['maps_url_2'] ?? '', $a['maps_embed_2'] ?? ''],
        ];
        foreach ($locales as $n => [$nombre, $direccion, $horario, $url, $embed]) {
            if (! $direccion) {
                continue;
            }
            DB::table('locales')->insert([
                'nombre' => $nombre ?: 'Local '.$n,
                'direccion' => $direccion,
                'horario' => $horario ?: null,
                'maps_url' => $url ?: null,
                'maps_embed' => $embed ?: null,
                'retos' => (string) $n === $localRetos,
                'orden' => $n,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
        // Siempre debe haber un local marcado para los retos
        if (DB::table('locales')->exists() && ! DB::table('locales')->where('retos', true)->exists()) {
            DB::table('locales')->orderBy('orden')->limit(1)->update(['retos' => true]);
        }

        foreach (['facebook', 'instagram', 'tiktok'] as $i => $tipo) {
            if (! empty($a[$tipo])) {
                DB::table('redes')->insert(['tipo' => $tipo, 'url' => $a[$tipo], 'orden' => $i + 1, 'created_at' => $ahora, 'updated_at' => $ahora]);
            }
        }

        Cache::forget('ajustes');
    }

    public function down(): void
    {
        Schema::dropIfExists('redes');
        Schema::dropIfExists('locales');
    }
};
