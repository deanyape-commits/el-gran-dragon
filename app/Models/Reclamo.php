<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Reclamo extends Model
{
    /** Plazo legal de respuesta (Ley 29571). */
    public const DIAS_HABILES_PLAZO = 15;

    protected $fillable = [
        'numero', 'tipo', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento',
        'domicilio', 'telefono', 'email', 'es_menor', 'apoderado_nombre', 'apoderado_documento',
        'bien_tipo', 'monto_reclamado', 'bien_descripcion', 'detalle', 'pedido',
        'respuesta', 'respondido_at',
    ];

    protected $casts = [
        'es_menor' => 'boolean',
        'monto_reclamado' => 'decimal:2',
        'respondido_at' => 'datetime',
    ];

    /** Crea el reclamo con número correlativo anual: 2026-000001. */
    public static function registrar(array $datos): self
    {
        return DB::transaction(function () use ($datos) {
            $anio = now()->year;
            $ultimo = self::where('numero', 'like', "$anio-%")->lockForUpdate()->max('numero');
            $siguiente = $ultimo ? ((int) substr($ultimo, 5)) + 1 : 1;

            return self::create($datos + ['numero' => $anio.'-'.str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT)]);
        });
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }

    public function getRespondidoAttribute(): bool
    {
        return $this->respondido_at !== null;
    }

    /** Fecha límite: 15 días hábiles (lunes a viernes) desde la recepción. */
    public function getFechaLimiteAttribute(): Carbon
    {
        $fecha = $this->created_at->copy()->startOfDay();
        $contados = 0;
        while ($contados < self::DIAS_HABILES_PLAZO) {
            $fecha->addDay();
            if (! $fecha->isWeekend()) {
                $contados++;
            }
        }

        return $fecha;
    }

    /** Días hábiles que faltan para el vencimiento (negativo si ya venció). */
    public function getDiasHabilesRestantesAttribute(): int
    {
        $hoy = now()->startOfDay();
        $limite = $this->fecha_limite;
        if ($hoy->gt($limite)) {
            return -(int) $limite->diffInWeekdays($hoy);
        }

        return (int) $hoy->diffInWeekdays($limite);
    }
}
