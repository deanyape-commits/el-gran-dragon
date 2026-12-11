<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reserva;
use App\Models\Reto;
use Illuminate\Http\Request;

/** Salón de la Fama con los nombres de los ganadores: solo para el administrador (la web pública no muestra nombres). */
class SalonController extends Controller
{
    public function index(Request $request)
    {
        $ganadores = Reserva::with('reto')
            ->where('estado', 'completada')->where('resultado', 'gano')
            ->when($request->filled('reto'), fn ($q) => $q->where('reto_id', $request->reto))
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = '%'.$request->q.'%';
                $q->where(fn ($w) => $w->where('nombres', 'like', $t)->orWhere('apellidos', 'like', $t)
                    ->orWhere('celular', 'like', $t)->orWhere('codigo', 'like', $t));
            })
            ->orderByDesc('fecha')->orderByDesc('hora')
            ->paginate(25)->withQueryString();

        $todos = Reserva::with('reto')->where('estado', 'completada')->where('resultado', 'gano')->get();

        return view('admin.salon.index', [
            'ganadores' => $ganadores,
            'total' => $todos->count(),
            'premios' => $todos->sum(fn ($r) => (float) $r->reto->premio),
            'retos' => Reto::orderBy('orden')->get(['id', 'nombre']),
        ]);
    }
}
