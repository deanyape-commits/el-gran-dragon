<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Reto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Usuario administrador. La contraseña inicial sale de ADMIN_PASSWORD en .env;
        // si no está definida se genera una aleatoria y se muestra una sola vez.
        // Si el usuario ya existe, su contraseña no se toca.
        if (! User::where('email', 'admin@elgrandragon.pe')->exists()) {
            $clave = config('app.admin_password') ?: Str::password(16, symbols: false);

            User::create(['email' => 'admin@elgrandragon.pe', 'name' => 'Mercedes', 'password' => Hash::make($clave)]);

            if (! config('app.admin_password')) {
                $this->command?->warn("Contraseña inicial del panel (guárdala y cámbiala en Configuración): {$clave}");
            }
        }

        Ajuste::guardar(Ajuste::DEFAULTS);

        $juevesADomingo = [4, 5, 6, 0];

        $retos = [
            [
                'nombre' => 'Hamburguesa Extrema',
                'modalidad' => 'individual',
                'etiqueta' => 'Individual',
                'participantes' => '1',
                'tiempo' => '10 a 12 min',
                'inscripcion' => 80, 'adelanto' => 40, 'premio' => 1000,
                'descripcion' => 'Hamburguesa de varios pisos con pollo, hot dog, tocino, huevo y una porción de papas fritas.',
                'reglas' => "Debes terminar todo el plato dentro del tiempo límite.\nNo se permite ayuda de otras personas.",
                'imagen' => 'img/reto-hamburguesa.jpeg', 'imagen_posicion' => '50% 58%',
            ],
            [
                'nombre' => 'Alitas Picantes Extremo',
                'modalidad' => 'individual',
                'etiqueta' => 'Picante',
                'participantes' => '1',
                'tiempo' => '8 a 10 min',
                'inscripcion' => 70, 'adelanto' => 35, 'premio' => 1000,
                'descripcion' => 'Alitas bañadas en salsa extra picante sobre una cama de papas fritas.',
                'reglas' => "Debes terminar todas las alitas y las papas dentro del tiempo límite.\nNo se permite ayuda de otras personas.",
                'imagen' => 'img/reto-alitas.jpeg', 'imagen_posicion' => '60% 55%',
            ],
            [
                'nombre' => 'Salchipapa Extrema',
                'modalidad' => 'pareja',
                'etiqueta' => '2 personas',
                'participantes' => '2',
                'tiempo' => '33 + 7 min',
                'inscripcion' => 120, 'adelanto' => 60, 'premio' => 2000,
                'descripcion' => 'Bandeja gigante de salchipapa con nuggets y alitas. Participan 2 personas: principal y comodín.',
                'reglas' => "El principal tiene 33 minutos.\nLuego entra el comodín con 7 minutos para terminar lo que quede.\nTiempo total: 40 minutos.",
                'imagen' => 'img/reto-salchipapa.jpeg', 'imagen_posicion' => '50% 47%',
            ],
            [
                'nombre' => 'Salchipapa Grupal Extrema',
                'modalidad' => 'grupal',
                'etiqueta' => 'Grupal 3–4',
                'participantes' => '3 a 4',
                'tiempo' => '6 a 8 min',
                'inscripcion' => 120, 'adelanto' => 60, 'premio' => 2000,
                'descripcion' => 'La misma bandeja gigante, pero para un equipo. Todos comen al mismo tiempo.',
                'reglas' => "4 participantes: 6 minutos.\n3 participantes: 8 minutos.\n+2 minutos por 2 dinámicas.\nTodos comen al mismo tiempo.",
                'imagen' => 'img/reto-grupal.jpeg', 'imagen_posicion' => '50% 45%',
            ],
        ];

        foreach ($retos as $i => $reto) {
            Reto::updateOrCreate(['nombre' => $reto['nombre']], $reto + ['dias' => $juevesADomingo, 'orden' => $i + 1, 'activo' => true]);
        }

        // Carta real (solo si aún no hay carta cargada, para no pisar cambios hechos en el panel)
        if (! Categoria::exists()) {
            $this->call(CartaSeeder::class);
        }

        $this->call(PortadaSeeder::class);
    }
}
