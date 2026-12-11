<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Destacado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DestacadoController extends Controller
{
    public function index()
    {
        return view('admin.destacados.index', [
            'destacados' => Destacado::with('plato', 'reto')->orderBy('orden')->orderBy('id')->get(),
            'categorias' => Categoria::with('platos')->orderBy('orden')->get(),
            'retos' => \App\Models\Reto::orderBy('orden')->get(['id', 'nombre', 'activo']),
        ]);
    }

    public function store(Request $request)
    {
        if (Destacado::count() >= Destacado::MAXIMO) {
            return back()->with('error', 'Ya tienes '.Destacado::MAXIMO.' fotos. Elimina o reemplaza una para agregar otra.');
        }

        $datos = $this->validar($request, true);
        $datos['imagen'] = \App\Support\Imagenes::guardar($request->file('imagen'), 'destacados', 1200);
        $datos['orden'] = (Destacado::max('orden') ?? 0) + 1;
        Destacado::create($datos);

        return redirect()->route('admin.destacados.index')->with('ok', 'Foto agregada a la portada.');
    }

    public function update(Request $request, Destacado $destacado)
    {
        $datos = $this->validar($request, false);

        if ($request->hasFile('imagen')) {
            $this->borrarImagen($destacado->imagen);
            $datos['imagen'] = \App\Support\Imagenes::guardar($request->file('imagen'), 'destacados', 1200);
        }

        $destacado->update($datos);

        return redirect()->route('admin.destacados.index')->with('ok', 'Foto de portada actualizada.');
    }

    /** Sube o baja una posición en la vitrina. */
    public function mover(Destacado $destacado, string $direccion)
    {
        $lista = Destacado::orderBy('orden')->orderBy('id')->get()->values();
        $i = $lista->search(fn ($d) => $d->id === $destacado->id);
        $j = $direccion === 'arriba' ? $i - 1 : $i + 1;

        if ($j >= 0 && $j < $lista->count()) {
            $otro = $lista[$j];
            $lista[$j] = $destacado;
            $lista[$i] = $otro;
            $lista->each(fn ($d, $k) => $d->update(['orden' => $k + 1]));
        }

        return back();
    }

    public function destroy(Destacado $destacado)
    {
        $this->borrarImagen($destacado->imagen);
        $destacado->delete();

        return redirect()->route('admin.destacados.index')->with('ok', 'Foto eliminada de la portada.');
    }

    private function validar(Request $request, bool $nueva): array
    {
        $datos = $request->validate([
            'imagen' => [$nueva ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'titulo' => ['required', 'string', 'max:60'],
            'etiqueta' => ['nullable', 'string', 'max:30'],
            'plato_id' => ['nullable', 'exists:platos,id'],
            'reto_id' => ['nullable', 'exists:retos,id'],
            'imagen_posicion' => ['nullable', 'regex:/^\d{1,3}% \d{1,3}%$/'],
        ], [
            'imagen.max' => 'La foto no debe pesar más de 10 MB.',
            'imagen_posicion.regex' => 'Usa el formato 50% 50%.',
        ], ['titulo' => 'el nombre del plato', 'imagen' => 'la foto']);

        $datos['activo'] = $request->boolean('activo');
        $datos['recorte'] = $request->boolean('recorte');
        if (! empty($datos['reto_id'])) {
            $datos['plato_id'] = null; // un reto ya muestra su propio premio y precio
        }
        $datos['imagen_posicion'] = $datos['imagen_posicion'] ?? '50% 50%';
        unset($datos['imagen']);

        return $datos;
    }

    private function borrarImagen(?string $ruta): void
    {
        if ($ruta && ! Str::startsWith($ruta, 'img/')) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
