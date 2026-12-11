<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Copias de seguridad de la web en un ZIP:
 * - La base de datos completa (reservas, carta, retos, reclamos, configuración).
 * - Los comprobantes de pago Yape/Plin/transferencia (carpeta privada).
 * - Las fotos subidas desde el panel (retos, portada, carta).
 *
 * Los videos NO se incluyen: pesan mucho (decenas de MB) y el negocio ya los tiene en el celular/redes.
 * Se guardan en storage/app/respaldos y se conservan los últimos MANTENER.
 */
class Respaldo
{
    public const MANTENER = 14;

    public static function carpeta(): string
    {
        return storage_path('app/respaldos');
    }

    /** Crea un respaldo nuevo y borra los más antiguos. Devuelve la ruta del ZIP. */
    public static function crear(): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión zip de PHP no está activa (extension=zip en php.ini).');
        }

        File::ensureDirectoryExists(self::carpeta());
        $nombre = 'respaldo-'.now()->format('Y-m-d_His');
        $zipRuta = self::carpeta()."/{$nombre}.zip";
        $temporal = self::carpeta()."/{$nombre}.sqlite";

        $zip = new ZipArchive;
        if ($zip->open($zipRuta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("No se pudo crear {$zipRuta}");
        }

        try {
            // Base de datos: copia consistente aunque haya visitas guardando datos en ese momento
            $db = DB::connection();
            if ($db->getDriverName() === 'sqlite') {
                $archivoDb = $db->getConfig('database');
                if ($db->transactionLevel() === 0) {
                    DB::statement('VACUUM INTO ?', [$temporal]);
                    $zip->addFile($temporal, 'base-de-datos/database.sqlite');
                } elseif (is_file($archivoDb)) {
                    // Dentro de una transacción SQLite no permite VACUUM: se copia el archivo tal cual
                    $zip->addFile($archivoDb, 'base-de-datos/database.sqlite');
                } else {
                    $zip->addFromString('base-de-datos/LEEME.txt', 'Base de datos en memoria: no hay archivo que respaldar.');
                }
            } else {
                $zip->addFromString('base-de-datos/LEEME.txt', 'La base de datos no es SQLite: respáldala con mysqldump o desde el panel del hosting.');
            }

            self::agregarCarpeta($zip, storage_path('app/private'), 'comprobantes');
            self::agregarCarpeta($zip, storage_path('app/public'), 'fotos', excluir: ['videos']);

            $zip->addFromString('LEEME.txt', implode("\n", [
                'Respaldo de El Gran Dragón — '.now()->format('d/m/Y H:i'),
                '',
                'Para restaurar:',
                '1. base-de-datos/database.sqlite  -> copiar a database/database.sqlite',
                '2. comprobantes/                   -> copiar a storage/app/private/',
                '3. fotos/                          -> copiar a storage/app/public/',
                '4. Ejecutar: php artisan optimize:clear',
            ]));

            $zip->close();
        } finally {
            File::delete($temporal);
        }

        self::limpiar();

        return $zipRuta;
    }

    /** Lista de respaldos, del más reciente al más antiguo: [nombre, tamaño en bytes, fecha]. */
    public static function lista(): array
    {
        return collect(File::glob(self::carpeta().'/respaldo-*.zip'))
            ->map(fn ($f) => ['nombre' => basename($f), 'tamano' => filesize($f), 'fecha' => \Carbon\Carbon::createFromTimestamp(filemtime($f))])
            ->sortByDesc('nombre')->values()->all();
    }

    /** Ruta de un respaldo por su nombre (o null si no existe o el nombre no es válido). */
    public static function ruta(string $nombre): ?string
    {
        if (! preg_match('/^respaldo-[\d_-]+\.zip$/', $nombre)) {
            return null;
        }
        $ruta = self::carpeta().'/'.$nombre;

        return is_file($ruta) ? $ruta : null;
    }

    private static function limpiar(): void
    {
        foreach (array_slice(self::lista(), self::MANTENER) as $viejo) {
            File::delete(self::carpeta().'/'.$viejo['nombre']);
        }
    }

    private static function agregarCarpeta(ZipArchive $zip, string $origen, string $destino, array $excluir = []): void
    {
        if (! is_dir($origen)) {
            return;
        }
        foreach (File::allFiles($origen) as $archivo) {
            $relativa = str_replace('\\', '/', $archivo->getRelativePathname());
            $primera = explode('/', $relativa)[0];
            if (in_array($primera, $excluir, true) || $archivo->getFilename() === '.gitignore') {
                continue;
            }
            $zip->addFile($archivo->getPathname(), "{$destino}/{$relativa}");
        }
    }
}
