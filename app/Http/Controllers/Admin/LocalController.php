<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Local;
use Illuminate\Http\Request;

class LocalController extends Controller
{
    public function index()
    {
        return view('admin.locales.index', ['locales' => Local::ordenados()->get()]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $datos['orden'] ??= (Local::max('orden') ?? 0) + 1;
        $local = Local::create($datos);

        if ($request->boolean('retos') || Local::count() === 1) {
            $local->marcarParaRetos();
        }

        return redirect()->route('admin.locales.index')->with('ok', "Local «{$local->nombre}» añadido.");
    }

    public function update(Request $request, Local $local)
    {
        $local->update($this->validar($request));

        if ($request->boolean('retos')) {
            $local->marcarParaRetos();
        }

        return redirect()->route('admin.locales.index')->with('ok', "Local «{$local->nombre}» actualizado.");
    }

    public function retos(Local $local)
    {
        $local->marcarParaRetos();

        return back()->with('ok', "Los retos ahora se hacen en «{$local->nombre}».");
    }

    public function destroy(Local $local)
    {
        $nombre = $local->nombre;
        $local->delete();

        return redirect()->route('admin.locales.index')->with('ok', "Local «{$nombre}» eliminado.");
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            'direccion' => ['required', 'string', 'max:200'],
            'horario' => ['nullable', 'string', 'max:150'],
            'maps_url' => ['nullable', 'url', 'max:500'],
            'maps_embed' => ['nullable', 'url', 'max:1000', 'starts_with:https://www.google.com/maps/embed'],
            'orden' => ['nullable', 'integer', 'min:0'],
        ], [
            'maps_embed.starts_with' => 'Pega el enlace "src" del código para insertar de Google Maps (empieza con https://www.google.com/maps/embed).',
        ], [
            'nombre' => 'el nombre del local',
            'direccion' => 'la dirección',
            'horario' => 'el horario',
            'maps_url' => 'el enlace "Cómo llegar"',
            'maps_embed' => 'el mapa insertado',
        ]);

        if (! isset($datos['orden'])) {
            unset($datos['orden']); // vacío: conserva el orden actual
        }

        return $datos;
    }
}
