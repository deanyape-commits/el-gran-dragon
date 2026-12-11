<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Red;
use Illuminate\Http\Request;

class RedController extends Controller
{
    public function index()
    {
        return view('admin.redes.index', ['redes' => Red::orderBy('orden')->orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $datos['orden'] = (Red::max('orden') ?? 0) + 1;
        $red = Red::create($datos);

        return redirect()->route('admin.redes.index')->with('ok', "{$red->nombre} añadido.");
    }

    public function update(Request $request, Red $red)
    {
        $red->update($this->validar($request));

        return redirect()->route('admin.redes.index')->with('ok', "{$red->nombre} actualizado.");
    }

    public function destroy(Red $red)
    {
        $nombre = $red->nombre;
        $red->delete();

        return redirect()->route('admin.redes.index')->with('ok', "{$nombre} eliminado.");
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'tipo' => ['required', 'in:'.implode(',', array_keys(Red::TIPOS))],
            'url' => ['required', 'url', 'max:500'],
            'orden' => ['nullable', 'integer', 'min:0'],
        ], [
            'url.url' => 'Pega el enlace completo, empezando con https://',
        ], ['tipo' => 'la red social', 'url' => 'el enlace']);

        if (! isset($datos['orden'])) {
            unset($datos['orden']);
        }

        return $datos;
    }
}
