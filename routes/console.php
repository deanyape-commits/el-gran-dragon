<?php

use App\Models\Categoria;
use App\Models\Destacado;
use App\Models\Reto;
use App\Support\Imagenes;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Optimiza las fotos ya subidas (retos, portada y categorías de la carta):
 * las reduce a 1200 px y las convierte a WebP. Las fotos nuevas se optimizan solas al subirlas.
 */
Artisan::command('imagenes:optimizar', function () {
    if (! Imagenes::disponible()) {
        $this->error('La extensión GD de PHP no está activa. Actívala en php.ini (extension=gd).');

        return 1;
    }

    $disco = Storage::disk('public');
    $antes = 0;
    $despues = 0;
    $filas = [];

    $modelos = [
        'Reto' => Reto::all(),
        'Portada' => Destacado::all(),
        'Carta' => Categoria::whereNotNull('imagen')->get(),
    ];

    foreach ($modelos as $tipo => $registros) {
        foreach ($registros as $registro) {
            $ruta = $registro->imagen;
            if (! $ruta || Str::startsWith($ruta, 'img/') || ! $disco->exists($ruta)) {
                continue;
            }
            $pesoAntes = $disco->size($ruta);
            $nueva = Imagenes::optimizarRuta($ruta, 1200) ?? $ruta;
            if ($nueva !== $ruta) {
                $registro->imagen = $nueva;
                $registro->saveQuietly();
            }
            $pesoDespues = $disco->size($nueva);
            $antes += $pesoAntes;
            $despues += $pesoDespues;
            $filas[] = [$tipo, Str::limit($registro->nombre ?? $registro->titulo, 28), round($pesoAntes / 1024).' KB', round($pesoDespues / 1024).' KB'];
        }
    }

    $this->table(['Sección', 'Nombre', 'Antes', 'Después'], $filas);
    $this->info(sprintf('Total: %.1f MB → %.1f MB (ahorro de %d%%)', $antes / 1048576, $despues / 1048576, $antes ? round(100 - $despues * 100 / $antes) : 0));

    return 0;
})->purpose('Reduce y convierte a WebP las fotos ya subidas desde el panel');

/*
 * Copia de seguridad: base de datos + comprobantes + fotos en storage/app/respaldos (se guardan los últimos 14).
 * Se ejecuta sola todos los días a las 3:00 a. m. si el servidor corre "php artisan schedule:run" cada minuto
 * (cron en el hosting; ver README). También se puede crear desde el panel: Configuración → Copias de seguridad.
 */
Artisan::command('respaldo:crear', function () {
    $ruta = \App\Support\Respaldo::crear();
    $this->info(sprintf('Respaldo creado: %s (%.1f MB)', basename($ruta), filesize($ruta) / 1048576));
})->purpose('Crea una copia de seguridad de la base de datos, comprobantes y fotos');

\Illuminate\Support\Facades\Schedule::command('respaldo:crear')->dailyAt('03:00')->withoutOverlapping();
