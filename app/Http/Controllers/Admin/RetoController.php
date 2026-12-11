<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class RetoController extends Controller
{
    public function index()
    {
        return view('admin.retos.index', ['retos' => Reto::withCount('reservas')->orderBy('orden')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.retos.form', ['reto' => new Reto(['dias' => [4, 5, 6, 0], 'activo' => true, 'modalidad' => 'individual', 'participantes' => '1'])]);
    }

    public function store(Request $request)
    {
        $reto = Reto::create($this->validar($request));

        return redirect()->route('admin.retos.index')->with('ok', "Reto «{$reto->nombre}» creado.");
    }

    public function edit(Reto $reto)
    {
        return view('admin.retos.form', compact('reto'));
    }

    public function update(Request $request, Reto $reto)
    {
        $reto->update($this->validar($request, $reto));

        return redirect()->route('admin.retos.index')->with('ok', "Reto «{$reto->nombre}» actualizado.");
    }

    public function toggle(Reto $reto)
    {
        $reto->update(['activo' => ! $reto->activo]);

        return back()->with('ok', "«{$reto->nombre}» ".($reto->activo ? 'ahora se muestra en la web.' : 'se ocultó de la web.'));
    }

    public function destroy(Reto $reto)
    {
        if ($reto->reservas()->exists()) {
            return back()->with('error', 'Este reto tiene reservas registradas. Desactívalo en lugar de eliminarlo.');
        }

        $this->borrarImagen($reto->imagen);
        $reto->delete();

        return redirect()->route('admin.retos.index')->with('ok', 'Reto eliminado.');
    }

    private function validar(Request $request, ?Reto $reto = null): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'modalidad' => ['required', 'in:'.implode(',', array_keys(Reto::MODALIDADES))],
            'etiqueta' => ['nullable', 'string', 'max:30'],
            'participantes' => ['required', 'string', 'max:20'],
            'tiempo' => ['required', 'string', 'max:40'],
            'inscripcion' => ['required', 'numeric', 'min:0'],
            'premio' => ['required', 'numeric', 'min:0'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'reglas' => ['nullable', 'string', 'max:3000'],
            'dias' => ['nullable', 'array'], // sin días: el reto se muestra pero no se puede reservar
            'dias.*' => ['integer', 'between:0,6'],
            'imagen' => [$reto ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'imagen_posicion' => ['nullable', 'regex:/^\d{1,3}% \d{1,3}%$/'],
            'orden' => ['nullable', 'integer', 'min:0'],
        ]);

        $datos['dias'] = array_map('intval', $datos['dias'] ?? []);
        $datos['activo'] = $request->boolean('activo');
        $datos['orden'] = $datos['orden'] ?? 0;
        $datos['imagen_posicion'] = ($datos['imagen_posicion'] ?? null) ?: '50% 50%';

        if ($request->hasFile('imagen')) {
            if ($reto) {
                $this->borrarImagen($reto->imagen);
            }
            $datos['imagen'] = \App\Support\Imagenes::guardar($request->file('imagen'), 'retos', 1200);
        } else {
            unset($datos['imagen']);
        }

        return $datos;
    }

    private function borrarImagen(?string $ruta): void
    {
        if ($ruta && ! Str::startsWith($ruta, 'img/')) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
