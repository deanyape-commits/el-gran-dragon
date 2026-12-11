<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    /** Cómo se dibuja la categoría en la carta de la web. */
    public const ESTILOS = [
        'lista' => 'Lista (panel con barra naranja)',
        'cajas' => 'Cajas "Incluye" (como los Mostritos)',
        'ancho' => 'Ancho completo en 2 columnas (como Parrillas)',
    ];

    protected $fillable = ['nombre', 'estilo', 'imagen', 'imagen_posicion', 'orden'];

    public function getImagenUrlAttribute(): ?string
    {
        return $this->imagen ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->imagen) : null;
    }

    public function platos(): HasMany
    {
        return $this->hasMany(Plato::class)->orderBy('orden')->orderBy('id');
    }
}
