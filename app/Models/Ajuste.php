<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Ajuste extends Model
{
    protected $table = 'ajustes';

    protected $fillable = ['clave', 'valor'];

    /** Valores por defecto de la configuración del negocio. */
    public const DEFAULTS = [
        'razon_social' => '',
        'ruc' => '',
        'direccion' => '',
        'email' => '',
        'whatsapp' => '969866679',
        'yape_titular' => 'Mercedes Jany Tingo',
        'banco_nombre' => '',
        'banco_titular' => '',
        'banco_cuenta' => '',
        'banco_cci' => '',
        'horario_restaurante' => '',
        'hora_inicio_retos' => '14',
        'hora_fin_retos' => '20',
        'anticipacion_dias' => '1',
        'cupos_por_hora' => '2',
        'facebook' => '',
        'instagram' => '',
        'tiktok' => '',
        // Copia automática de los datos del primer local (los gestiona el modelo Local)
        'maps_url' => '',
    ];

    /** Locales para mostrar en la web (Panel → Locales). */
    public static function locales(): array
    {
        $locales = Schema::hasTable('locales')
            ? Local::ordenados()->get()->map(fn (Local $l) => [
                'id' => $l->id,
                'nombre' => $l->nombre,
                'direccion' => $l->direccion,
                'horario' => $l->horario,
                'maps_url' => $l->maps_url,
                'maps_embed' => $l->maps_embed,
                'retos' => $l->retos,
            ])->all()
            : [];

        // Sin locales registrados: un local "próximamente" para que la sección no quede vacía
        if (! $locales) {
            $locales[] = ['id' => null, 'nombre' => 'El Gran Dragón', 'direccion' => '', 'horario' => '', 'maps_url' => '', 'maps_embed' => '', 'retos' => true];
        }

        return $locales;
    }

    /** El local donde se realizan los retos. */
    public static function localRetos(): array
    {
        $locales = collect(self::locales());

        return $locales->firstWhere('retos', true) ?? $locales->first();
    }

    /** ¿Hay más de un local registrado? */
    public static function variosLocales(): bool
    {
        return count(self::locales()) > 1;
    }

    public static function todos(): array
    {
        $guardados = Cache::rememberForever('ajustes', function () {
            if (! Schema::hasTable('ajustes')) {
                return [];
            }

            return self::pluck('valor', 'clave')->map(fn ($v) => $v ?? '')->all();
        });

        // Los valores por defecto se mezclan fuera de la caché para que las claves nuevas siempre existan
        return array_merge(self::DEFAULTS, $guardados);
    }

    public static function valor(string $clave, $default = null)
    {
        $valor = self::todos()[$clave] ?? null;

        return ($valor === null || $valor === '') ? $default : $valor;
    }

    public static function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            self::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
        Cache::forget('ajustes');
    }

    /** ¿Hay datos bancarios configurados para aceptar transferencias? */
    public static function aceptaTransferencia(): bool
    {
        return self::valor('banco_nombre') && self::valor('banco_cuenta');
    }

    /** Métodos de adelanto disponibles según la configuración. */
    public static function metodosAdelanto(): array
    {
        $metodos = \App\Models\Reserva::METODOS_ADELANTO;
        if (! self::aceptaTransferencia()) {
            unset($metodos['transferencia']);
        }

        return $metodos;
    }

    /** Horas disponibles para retos: ["14:00", "15:00", ...]. */
    public static function horasRetos(): array
    {
        $inicio = (int) self::valor('hora_inicio_retos', 14);
        $fin = (int) self::valor('hora_fin_retos', 20);

        return collect(range($inicio, max($inicio, $fin - 1)))
            ->map(fn ($h) => str_pad($h, 2, '0', STR_PAD_LEFT).':00')
            ->all();
    }
}
