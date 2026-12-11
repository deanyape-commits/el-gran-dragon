<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoriaController extends Controller
{
    public function store(Request $request)
    {
        $datos = $request->validate(['nombre' => ['required', 'string', 'max:40']]);
        $categoria = Categoria::create($datos + ['orden' => (Categoria::max('orden') ?? 0) + 1]);

        return redirect()->route('admin.platos.index', ['categoria' => $categoria->id])->with('ok', 'Categoría creada.');
    }

    public function update(Request $request, Categoria $categoria)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:40'],
            'estilo' => ['required', 'in:'.implode(',', array_keys(Categoria::ESTILOS))],
            'orden' => ['nullable', 'integer', 'min:0'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'imagen_posicion' => ['nullable', 'regex:/^\d{1,3}% \d{1,3}%$/'],
        ], [
            'imagen.max' => 'La imagen no debe pesar más de 10 MB.',
            'imagen_posicion.regex' => 'Usa el formato 50% 50%.',
        ], ['imagen' => 'la imagen']);

        if (! isset($datos['orden'])) {
            unset($datos['orden']);
        }
        $datos['imagen_posicion'] = ($datos['imagen_posicion'] ?? null) ?: '50% 50%';

        if ($request->hasFile('imagen')) {
            $this->borrarImagen($categoria->imagen);
            $datos['imagen'] = \App\Support\Imagenes::guardar($request->file('imagen'), 'categorias', 1200);
        } elseif ($request->boolean('quitar_imagen')) {
            $this->borrarImagen($categoria->imagen);
            $datos['imagen'] = null;
        } else {
            unset($datos['imagen']);
        }

        $categoria->update($datos);

        return redirect()->route('admin.platos.index', ['categoria' => $categoria->id])->with('ok', 'Categoría actualizada.');
    }

    public function destroy(Categoria $categoria)
    {
        if ($categoria->platos()->exists()) {
            return back()->with('error', 'La categoría tiene platos. Elimínalos o muévelos primero.');
        }
        $this->borrarImagen($categoria->imagen);
        $categoria->delete();

        return redirect()->route('admin.platos.index')->with('ok', 'Categoría eliminada.');
    }

    private function borrarImagen(?string $ruta): void
    {
        if ($ruta) {
            Storage::disk('public')->delete($ruta);
        }
    }
}
