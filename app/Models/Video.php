<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Video extends Model
{
    /** Tamaño máximo de un video subido (KB): 500 MB. PHP debe permitir al menos esto (upload_max_filesize / post_max_size). */
    public const MAX_KB = 512000;

    /** Duración máxima de un video subido (segundos): 5 minutos. */
    public const MAX_SEGUNDOS = 300;

    /**
     * Duración en segundos de un MP4/MOV leyendo su encabezado (caja "mvhd"), sin programas externos.
     * Devuelve null si no se puede leer (p. ej. WEBM): en ese caso la duración la controla el navegador.
     */
    public static function duracionMp4(string $ruta): ?float
    {
        $f = @fopen($ruta, 'rb');
        if (! $f) {
            return null;
        }
        $tamanoArchivo = filesize($ruta);

        // Recorre las cajas de un nivel buscando $tipo; devuelve [inicio del contenido, fin]
        $buscar = function (int $desde, int $hasta, string $tipo) use ($f): ?array {
            $pos = $desde;
            while ($pos + 8 <= $hasta) {
                fseek($f, $pos);
                $cab = fread($f, 8);
                if (strlen($cab) < 8) {
                    return null;
                }
                $tam = unpack('N', substr($cab, 0, 4))[1];
                $nombre = substr($cab, 4, 4);
                $inicio = $pos + 8;
                if ($tam === 1) { // tamaño de 64 bits
                    $grande = unpack('J', fread($f, 8))[1];
                    $tam = $grande;
                    $inicio += 8;
                } elseif ($tam === 0) { // hasta el final
                    $tam = $hasta - $pos;
                }
                if ($tam < 8) {
                    return null;
                }
                if ($nombre === $tipo) {
                    return [$inicio, min($pos + $tam, $hasta)];
                }
                $pos += $tam;
            }

            return null;
        };

        try {
            $moov = $buscar(0, $tamanoArchivo, 'moov');
            $mvhd = $moov ? $buscar($moov[0], $moov[1], 'mvhd') : null;
            if (! $mvhd) {
                return null;
            }
            fseek($f, $mvhd[0]);
            $datos = fread($f, 32);
            $version = ord($datos[0]);
            if ($version === 1) {
                $escala = unpack('N', substr($datos, 20, 4))[1];
                $duracion = unpack('J', substr($datos, 24, 8))[1];
            } else {
                $escala = unpack('N', substr($datos, 12, 4))[1];
                $duracion = unpack('N', substr($datos, 16, 4))[1];
            }

            return $escala > 0 ? $duracion / $escala : null;
        } catch (\Throwable) {
            return null;
        } finally {
            fclose($f);
        }
    }

    public const TIPOS = [
        'archivo' => 'Archivo subido',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
    ];

    public const FORMATOS = [
        'horizontal' => 'Horizontal 16:9',
        'vertical' => 'Vertical 9:16 (TikTok, Reels, Shorts)',
    ];

    protected $fillable = ['titulo', 'detalle', 'reto_id', 'tipo', 'formato', 'archivo', 'youtube_id', 'tiktok_id'];

    public function reto(): BelongsTo
    {
        return $this->belongsTo(Reto::class);
    }

    /** Extrae el ID de un enlace de YouTube (watch, youtu.be, shorts, embed, live). */
    public static function idDeYoutube(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $patron = '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i';

        return preg_match($patron, $url, $m) ? $m[1] : null;
    }

    public static function esShortDeYoutube(?string $url): bool
    {
        return (bool) preg_match('~youtube\.com/shorts/~i', (string) $url);
    }

    /** Extrae el ID de un enlace de TikTok: tiktok.com/@usuario/video/7312345678901234567 */
    public static function idDeTiktok(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return preg_match('~tiktok\.com/(?:@[^/]+/video/|embed/(?:v2/)?|player/v1/)(\d{15,25})~i', $url, $m) ? $m[1] : null;
    }

    public function getVerticalAttribute(): bool
    {
        return $this->formato === 'vertical';
    }

    public function getArchivoUrlAttribute(): ?string
    {
        return $this->archivo ? Storage::disk('public')->url($this->archivo) : null;
    }

    public function getMiniaturaAttribute(): ?string
    {
        return $this->youtube_id ? "https://i.ytimg.com/vi/{$this->youtube_id}/hqdefault.jpg" : null;
    }

    /** URL del reproductor que se carga al tocar "play". */
    public function getEmbedUrlAttribute(): ?string
    {
        return match ($this->tipo) {
            'youtube' => "https://www.youtube-nocookie.com/embed/{$this->youtube_id}?autoplay=1&rel=0&modestbranding=1",
            'tiktok' => "https://www.tiktok.com/player/v1/{$this->tiktok_id}?autoplay=1&music_info=0&description=0&rel=0",
            default => null,
        };
    }

    /** Enlace para abrir el video en su plataforma. */
    public function getEnlaceAttribute(): ?string
    {
        return match ($this->tipo) {
            'youtube' => 'https://youtu.be/'.$this->youtube_id,
            'tiktok' => 'https://www.tiktok.com/embed/v2/'.$this->tiktok_id,
            default => $this->archivo_url,
        };
    }
}
