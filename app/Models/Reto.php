<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Reto extends Model
{
    public const MODALIDADES = [
        'individual' => 'Individual',
        'pareja' => 'Pareja (principal + comodín)',
        'grupal' => 'Grupal',
    ];

    protected $fillable = [
        'nombre', 'slug', 'modalidad', 'etiqueta', 'participantes', 'tiempo',
        'inscripcion', 'adelanto', 'premio', 'descripcion', 'reglas', 'dias',
        'imagen', 'imagen_posicion', 'activo', 'orden',
    ];

    protected $casts = [
        'dias' => 'array',
        'activo' => 'boolean',
        'inscripcion' => 'decimal:2',
        'adelanto' => 'decimal:2',
        'premio' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (Reto $reto) {
            // El adelanto siempre es el 50% de la inscripción
            $reto->adelanto = round((float) $reto->inscripcion * Reserva::PORCENTAJE_ADELANTO / 100, 2);

            if (! $reto->slug || $reto->isDirty('nombre')) {
                $base = Str::slug($reto->nombre);
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->where('id', '!=', $reto->id ?? 0)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $reto->slug = $slug;
            }
        });
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }

    public function scopeActivos(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('orden')->orderBy('id');
    }

    public function getImagenUrlAttribute(): string
    {
        if (! $this->imagen) {
            return asset('img/logo.jpg');
        }

        return Str::startsWith($this->imagen, 'img/')
            ? asset($this->imagen)
            : Storage::disk('public')->url($this->imagen);
    }

    public function getDiasTextoAttribute(): string
    {
        $nombres = dias_semana();
        $orden = array_keys($nombres);
        $dias = collect($this->dias ?? [])->map(fn ($d) => (int) $d)
            ->sortBy(fn ($d) => array_search($d, $orden))->values();

        return $dias->map(fn ($d) => $nombres[$d])->join(', ', ' y ');
    }

    /** Segundos del tiempo límite ("10 a 12 min" => 600, "33 + 7 min" => 2400). */
    public function getSegundosLimiteAttribute(): int
    {
        preg_match_all('/\d+/', (string) $this->tiempo, $m);
        $numeros = array_map('intval', $m[0]);
        if (! $numeros) {
            return 600;
        }
        $minutos = str_contains((string) $this->tiempo, '+') ? array_sum($numeros) : $numeros[0];

        return max(1, $minutos) * 60;
    }

    /** ¿Tiene días configurados? Sin días se muestra en la web pero no se puede reservar. */
    public function getTieneDiasAttribute(): bool
    {
        return ! empty($this->dias);
    }

    /** Texto de días para mostrar al público ("jueves, viernes y sábado" o "Por confirmar"). */
    public function getDiasPublicoAttribute(): string
    {
        return $this->tiene_dias ? ucfirst($this->dias_texto) : 'Días por confirmar';
    }

    public function permiteDia(int $diaSemana): bool
    {
        return in_array($diaSemana, array_map('intval', $this->dias ?? []), true);
    }
}
