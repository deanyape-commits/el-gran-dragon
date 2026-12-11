<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Optimiza las fotos que se suben desde el panel para que la web cargue rápido:
 * - Las reduce a un tamaño adecuado para pantalla (por defecto 1600 px en su lado mayor).
 * - Las convierte a WebP (mucho más liviano que PNG/JPG y conserva la transparencia).
 * Si el servidor no tiene GD, guarda la imagen tal cual (la web sigue funcionando).
 */
class Imagenes
{
    public const LADO_MAXIMO = 1600;

    public const CALIDAD = 82;

    /** Guarda una imagen subida en el disco público, ya optimizada. Devuelve la ruta relativa. */
    public static function guardar(UploadedFile $archivo, string $carpeta, int $ladoMaximo = self::LADO_MAXIMO): string
    {
        $ruta = $archivo->store($carpeta, 'public');

        return self::optimizarRuta($ruta, $ladoMaximo) ?? $ruta;
    }

    /**
     * Optimiza una imagen ya guardada en el disco público.
     * Devuelve la nueva ruta (puede cambiar la extensión a .webp) o null si no se pudo optimizar.
     */
    public static function optimizarRuta(string $ruta, int $ladoMaximo = self::LADO_MAXIMO): ?string
    {
        if (! self::disponible()) {
            return null;
        }

        $disco = Storage::disk('public');
        $origen = $disco->path($ruta);
        $imagen = self::abrir($origen);
        if (! $imagen) {
            return null;
        }

        $imagen = self::redimensionar($imagen, $ladoMaximo);

        $nueva = Str::beforeLast($ruta, '.').'.webp';
        $destino = $disco->path($nueva);
        imagepalettetotruecolor($imagen);
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);
        $ok = imagewebp($imagen, $destino, self::CALIDAD);
        imagedestroy($imagen);

        if (! $ok || ! is_file($destino)) {
            return null;
        }

        // Si por algún motivo el WebP salió más pesado, se conserva el original
        if ($nueva !== $ruta && filesize($destino) >= filesize($origen)) {
            @unlink($destino);

            return null;
        }

        if ($nueva !== $ruta) {
            $disco->delete($ruta);
        }

        return $nueva;
    }

    public static function disponible(): bool
    {
        return extension_loaded('gd') && function_exists('imagewebp');
    }

    private static function abrir(string $archivo): \GdImage|false
    {
        $tipo = @getimagesize($archivo)[2] ?? null;

        return match ($tipo) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($archivo),
            IMAGETYPE_PNG => @imagecreatefrompng($archivo),
            IMAGETYPE_WEBP => @imagecreatefromwebp($archivo),
            IMAGETYPE_GIF => @imagecreatefromgif($archivo),
            default => false,
        };
    }

    private static function redimensionar(\GdImage $imagen, int $ladoMaximo): \GdImage
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $escala = min(1, $ladoMaximo / max($ancho, $alto));
        if ($escala >= 1) {
            return $imagen;
        }

        $nuevoAncho = (int) round($ancho * $escala);
        $nuevoAlto = (int) round($alto * $escala);
        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagefill($lienzo, 0, 0, imagecolorallocatealpha($lienzo, 0, 0, 0, 127));
        imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);
        imagedestroy($imagen);

        return $lienzo;
    }
}
