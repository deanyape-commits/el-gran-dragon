<?php

namespace Database\Seeders;

use App\Models\Destacado;
use App\Models\Reto;
use Illuminate\Database\Seeder;

/**
 * Portada inicial: los 3 platos de los retos recortados (PNG sin fondo).
 * Solo se cargan si la portada está vacía, para no pisar cambios hechos en el panel.
 */
class PortadaSeeder extends Seeder
{
    public function run(): void
    {
        if (Destacado::exists()) {
            return;
        }

        $slides = [
            ['Hamburguesa Extrema', 'img/portada/reto-hamburguesa.png', 'Reto individual'],
            ['Alitas Picantes Extremo', 'img/portada/reto-alitas.png', 'Reto picante'],
            ['Salchipapa Extrema', 'img/portada/reto-salchipapa.png', 'Reto en pareja'],
        ];

        foreach ($slides as $i => [$nombreReto, $imagen, $etiqueta]) {
            $reto = Reto::where('nombre', $nombreReto)->first();

            Destacado::create([
                'imagen' => $imagen,
                'imagen_posicion' => '50% 50%',
                'titulo' => $nombreReto,
                'etiqueta' => $etiqueta,
                'reto_id' => $reto?->id,
                'recorte' => true,
                'activo' => true,
                'orden' => $i + 1,
            ]);
        }
    }
}
