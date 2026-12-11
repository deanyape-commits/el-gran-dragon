<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Destacado extends Model
{
    /** Cantidad máxima de platos en el carrusel de la portada. */
    public const MAXIMO = 10;

    protected $fillable = ['imagen', 'imagen_posicion', 'titulo', 'etiqueta', 'plato_id', 'reto_id', 'recorte', 'activo', 'orden'];

    protected $casts = ['activo' => 'boolean', 'recorte' => 'boolean'];

    public function plato(): BelongsTo
    {
        return $this->belongsTo(Plato::class);
    }

    public function reto(): BelongsTo
    {
        return $this->belongsTo(Reto::class);
    }

    public function scopeVisibles(Builder $q): Builder
    {
        return $q->where('activo', true)->orderBy('orden')->orderBy('id')->limit(self::MAXIMO);
    }

    public function getImagenUrlAttribute(): string
    {
        return Str::startsWith($this->imagen, 'img/')
            ? asset($this->imagen)
            : Storage::disk('public')->url($this->imagen);
    }

    /** Precio a mostrar si está vinculado a un plato de la carta. */
    public function getPrecioTextoAttribute(): ?string
    {
        if (! $this->plato || ((float) $this->plato->precio <= 0 && $this->plato->precio_2 === null)) {
            return null;
        }

        return $this->plato->precio_2 !== null
            ? 'Desde '.soles(min((float) $this->plato->precio, (float) $this->plato->precio_2))
            : soles($this->plato->precio);
    }
}
