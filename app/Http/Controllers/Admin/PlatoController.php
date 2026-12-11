<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Plato;
use Illuminate\Http\Request;

class PlatoController extends Controller
{
    public function index(Request $request)
    {
        $categorias = Categoria::withCount('platos')->orderBy('orden')->get();
        $actual = $categorias->firstWhere('id', (int) $request->categoria) ?? $categorias->first();

        return view('admin.platos.index', [
            'categorias' => $categorias,
            'actual' => $actual,
            'platos' => $actual ? $actual->platos()->get() : collect(),
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.platos.form', [
            'plato' => new Plato(['categoria_id' => $request->categoria, 'visible' => true, 'icono' => 'tools-kitchen-2']),
            'categorias' => Categoria::orderBy('orden')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $plato = Plato::create($this->validar($request));

        return redirect()->route('admin.platos.index', ['categoria' => $plato->categoria_id])->with('ok', 'Plato agregado.');
    }

    public function edit(Plato $plato)
    {
        return view('admin.platos.form', ['plato' => $plato, 'categorias' => Categoria::orderBy('orden')->get()]);
    }

    public function update(Request $request, Plato $plato)
    {
        $plato->update($this->validar($request));

        return redirect()->route('admin.platos.index', ['categoria' => $plato->categoria_id])->with('ok', 'Plato actualizado.');
    }

    public function toggle(Plato $plato)
    {
        $plato->update(['visible' => ! $plato->visible]);

        return back()->with('ok', "«{$plato->nombre}» ".($plato->visible ? 'ahora se muestra en la carta.' : 'se ocultó de la carta.'));
    }

    public function destroy(Plato $plato)
    {
        $categoria = $plato->categoria_id;
        $plato->delete();

        return redirect()->route('admin.platos.index', ['categoria' => $categoria])->with('ok', 'Plato eliminado.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'categoria_id' => ['required', 'exists:categorias,id'],
            'grupo' => ['nullable', 'string', 'max:60'],
            'nombre' => ['required', 'string', 'max:80'],
            'descripcion' => ['nullable', 'string', 'max:200'],
            'precio' => ['required', 'numeric', 'min:0'],
            'precio_etiqueta' => ['nullable', 'required_with:precio_2', 'string', 'max:20'],
            'precio_2' => ['nullable', 'numeric', 'min:0'],
            'precio_2_etiqueta' => ['nullable', 'required_with:precio_2', 'string', 'max:20'],
            'icono' => ['required', 'in:'.implode(',', array_keys(Plato::ICONOS))],
            'orden' => ['nullable', 'integer', 'min:0'],
        ], [
            'precio_etiqueta.required_with' => 'Con dos precios, indica qué significa cada uno (ej. Sin chaufa).',
            'precio_2_etiqueta.required_with' => 'Indica qué significa el segundo precio (ej. Con chaufa).',
        ]);
        $datos['visible'] = $request->boolean('visible');
        if (($datos['precio_2'] ?? null) === null) {
            $datos['precio_etiqueta'] = $datos['precio_etiqueta'] ?? null;
            $datos['precio_2_etiqueta'] = null;
        }
        $datos['orden'] = $datos['orden'] ?? 0;

        return $datos;
    }
}
