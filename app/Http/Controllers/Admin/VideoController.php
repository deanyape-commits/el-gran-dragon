<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reto;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VideoController extends Controller
{
    public function index()
    {
        return view('admin.videos.index', [
            'videos' => Video::with('reto')->latest()->get(),
            'retos' => $this->retos(),
        ]);
    }

    public function store(Request $request)
    {
        $video = new Video;
        $error = $this->guardar($request, $video);
        if ($error) {
            return back()->withInput()->withErrors($error);
        }

        return redirect()->route('admin.videos.index')->with('ok', 'Video agregado al Salón de la Fama.');
    }

    public function edit(Video $video)
    {
        return view('admin.videos.edit', ['video' => $video, 'retos' => $this->retos()]);
    }

    public function update(Request $request, Video $video)
    {
        $error = $this->guardar($request, $video);
        if ($error) {
            return back()->withInput()->withErrors($error);
        }

        return redirect()->route('admin.videos.index')->with('ok', 'Video actualizado.');
    }

    public function destroy(Video $video)
    {
        $this->borrarArchivo($video->archivo);
        $video->delete();

        return redirect()->route('admin.videos.index')->with('ok', 'Video eliminado.');
    }

    /**
     * Valida y guarda un video nuevo o editado.
     * Devuelve un arreglo de errores, o null si todo salió bien.
     */
    private function guardar(Request $request, Video $video): ?array
    {
        // Al editar un video subido, el archivo solo es obligatorio si se cambia a "archivo" desde otro tipo
        $tieneArchivo = $video->exists && $video->tipo === 'archivo' && $video->archivo;

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:100'],
            'detalle' => ['nullable', 'string', 'max:100'],
            'reto_id' => ['nullable', 'exists:retos,id'],
            'tipo' => ['required', 'in:'.implode(',', array_keys(Video::TIPOS))],
            'formato' => ['required', 'in:'.implode(',', array_keys(Video::FORMATOS))],
            'archivo' => [$tieneArchivo ? 'nullable' : 'required_if:tipo,archivo', 'nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.Video::MAX_KB],
            'youtube_url' => ['required_if:tipo,youtube', 'nullable', 'url', 'max:300'],
            'tiktok_url' => ['required_if:tipo,tiktok', 'nullable', 'url', 'max:300'],
        ], [
            'archivo.required_if' => 'Elige el archivo de video.',
            'archivo.mimetypes' => 'El video debe ser MP4, WEBM o MOV.',
            'archivo.max' => 'El video no debe pesar más de 500 MB. Baja la calidad a 720p o usa un enlace de YouTube o TikTok.',
            'archivo.uploaded' => 'El video no se pudo subir: probablemente pesa más de lo que permite el servidor (500 MB).',
            'youtube_url.required_if' => 'Pega el enlace del video de YouTube.',
            'tiktok_url.required_if' => 'Pega el enlace del video de TikTok.',
        ], ['titulo' => 'el título', 'detalle' => 'el detalle', 'youtube_url' => 'el enlace de YouTube', 'tiktok_url' => 'el enlace de TikTok']);

        // Duración máxima: 5 minutos (se lee del archivo MP4/MOV)
        if ($datos['tipo'] === 'archivo' && $request->hasFile('archivo')) {
            $segundos = Video::duracionMp4($request->file('archivo')->getRealPath());
            if ($segundos !== null && $segundos > Video::MAX_SEGUNDOS + 1) {
                return ['archivo' => sprintf('El video dura %d:%02d. El máximo es 5 minutos: recórtalo o súbelo a YouTube.', intdiv((int) $segundos, 60), (int) $segundos % 60)];
            }
        }

        $archivoAnterior = $video->archivo;
        $video->fill([
            'titulo' => $datos['titulo'],
            'detalle' => $datos['detalle'] ?? null,
            'reto_id' => $datos['reto_id'] ?? null,
            'tipo' => $datos['tipo'],
            'formato' => $datos['formato'],
        ]);

        if ($datos['tipo'] === 'youtube') {
            $id = Video::idDeYoutube($datos['youtube_url']);
            if (! $id) {
                return ['youtube_url' => 'No reconocemos ese enlace. Copia el enlace del video desde YouTube (botón Compartir).'];
            }
            $video->fill(['youtube_id' => $id, 'tiktok_id' => null, 'archivo' => null]);
            if (Video::esShortDeYoutube($datos['youtube_url'])) {
                $video->formato = 'vertical'; // los Shorts siempre son verticales
            }
        } elseif ($datos['tipo'] === 'tiktok') {
            $id = Video::idDeTiktok($datos['tiktok_url']);
            if (! $id) {
                return ['tiktok_url' => 'Usa el enlace completo del video, por ejemplo https://www.tiktok.com/@usuario/video/7312345678901234567. Ábrelo en el navegador de la computadora y copia la dirección.'];
            }
            $video->fill(['tiktok_id' => $id, 'youtube_id' => null, 'archivo' => null, 'formato' => 'vertical']);
        } else {
            $video->fill(['youtube_id' => null, 'tiktok_id' => null]);
            if ($request->hasFile('archivo')) {
                $video->archivo = $request->file('archivo')->store('videos', 'public');
            }
        }

        $video->save();

        // Si el archivo anterior ya no se usa (se reemplazó o se cambió a enlace), se borra
        if ($archivoAnterior && $archivoAnterior !== $video->archivo) {
            $this->borrarArchivo($archivoAnterior);
        }

        return null;
    }

    private function borrarArchivo(?string $ruta): void
    {
        if ($ruta) {
            Storage::disk('public')->delete($ruta);
        }
    }

    private function retos()
    {
        return Reto::orderBy('orden')->get(['id', 'nombre']);
    }
}
