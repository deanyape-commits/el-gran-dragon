<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use App\Models\Categoria;
use App\Models\Reserva;
use App\Models\Reto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /** Clave de caché de los datos de la portada (se borra al cambiar cualquier contenido: ver AppServiceProvider). */
    public const CACHE = 'portada';

    public function index()
    {
        // Los datos pesados se guardan en caché; lo que depende de la hora se calcula en cada visita
        $datos = Cache::remember(self::CACHE, now()->addMinutes(10), fn () => $this->datos());

        return view('home', $datos + [
            'fechaMinima' => now()->addDays((int) ajuste('anticipacion_dias', 1))->toDateString(),
            'sesion' => $this->proximaSesion($datos['retos']),
        ]);
    }

    private function datos(): array
    {
        $retos = Reto::activos()->get();

        $categorias = Categoria::orderBy('orden')
            ->with(['platos' => fn ($q) => $q->where('visible', true)])
            ->get()
            ->filter(fn ($c) => $c->platos->isNotEmpty())
            ->values();

        // Ganadores (para las estadísticas y el Salón de la Fama)
        $ganadores = Reserva::with('reto')
            ->where('estado', 'completada')->where('resultado', 'gano')
            ->get();
        $jugados = Reserva::where('estado', 'completada')->count();

        return [
            'videos' => \App\Models\Video::with('reto')->latest()->get(),
            'destacados' => \App\Models\Destacado::with('plato', 'reto')->visibles()->get()
                ->filter(fn ($d) => ! $d->reto_id || ($d->reto && $d->reto->activo))->values(),
            'retos' => $retos,
            'categorias' => $categorias,
            'horas' => Ajuste::horasRetos(),
            'metodosAdelanto' => Ajuste::metodosAdelanto(),
            'premioMaximo' => $retos->max('premio') ?? 0,
            'diasRetos' => (new Reto(['dias' => $retos->pluck('dias')->flatten()->unique()->values()->all()]))->dias_texto,
            // Salón de la Fama público: SIN nombres (solo reto, tiempo y mes). Los nombres solo los ve el admin en el panel.
            'salon' => $ganadores->sortByDesc('fecha')->take(8)->values()->map(fn (Reserva $g, $i) => [
                'numero' => $ganadores->count() - $i,
                'reto' => $g->reto->nombre,
                'tiempo' => $g->tiempo_logrado,
                'mes' => ucfirst($g->fecha->translatedFormat('M Y')),
            ]),
            'stats' => [
                'jugados' => $jugados,
                'ganadores' => $ganadores->count(),
                'premios' => $ganadores->sum(fn ($r) => (float) $r->reto->premio),
                // El porcentaje solo se muestra con suficientes retos jugados
                'exito' => $jugados >= 5 ? round($ganadores->count() / $jugados * 100) : null,
            ],
        ];
    }

    /** Estado en vivo para la portada: retos en curso ahora o la próxima sesión. */
    private function proximaSesion(Collection $retos): ?array
    {
        $dias = $retos->pluck('dias')->flatten()->map(fn ($d) => (int) $d)->unique();
        if ($dias->isEmpty()) {
            return null;
        }

        $inicio = (int) ajuste('hora_inicio_retos', 14);
        $fin = (int) ajuste('hora_fin_retos', 20);
        $hora = fn ($h) => hora_ampm(str_pad($h % 24, 2, '0', STR_PAD_LEFT).':00');
        $ahora = now();

        if ($dias->contains($ahora->dayOfWeek) && $ahora->hour >= $inicio && $ahora->hour < $fin) {
            return ['en_vivo' => true, 'texto' => 'Retos en curso ahora · hasta las '.$hora($fin)];
        }

        for ($i = 0; $i < 8; $i++) {
            $dia = $ahora->copy()->addDays($i);
            if (! $dias->contains($dia->dayOfWeek) || ($i === 0 && $ahora->hour >= $inicio)) {
                continue;
            }
            $cuando = match ($i) {
                0 => 'hoy',
                1 => 'mañana',
                default => 'el '.$dia->translatedFormat('l'),
            };

            return ['en_vivo' => false, 'texto' => "Próximos retos: {$cuando} desde las ".$hora($inicio)];
        }

        return null;
    }
}
