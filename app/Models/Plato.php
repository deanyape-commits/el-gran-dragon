<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plato extends Model
{
    /** Íconos de Tabler disponibles para los platos. */
    public const ICONOS = [
        'tools-kitchen-2' => 'Cubiertos',
        'meat' => 'Pollo / carne',
        'flame' => 'A la brasa',
        'bowl' => 'Arroz / chaufa',
        'grill' => 'Parrilla',
        'burger' => 'Hamburguesa',
        'pepper' => 'Picante',
        'salad' => 'Ensalada',
        'soup' => 'Caldo / sopa',
        'cup' => 'Refresco',
        'glass-full' => 'Jugo / vaso',
        'bottle' => 'Botella',
        'coffee' => 'Café / té',
        'ice-cream' => 'Postre',
    ];

    protected $fillable = [
        'categoria_id', 'grupo', 'nombre', 'descripcion', 'precio', 'precio_etiqueta',
        'precio_2', 'precio_2_etiqueta', 'icono', 'visible', 'orden',
    ];

    protected $casts = [
        'visible' => 'boolean',
        'precio' => 'decimal:2',
        'precio_2' => 'decimal:2',
    ];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function getTieneDosPreciosAttribute(): bool
    {
        return $this->precio_2 !== null;
    }

    /** "S/ 65 / S/ 70" para listados cortos. */
    public function getPrecioTextoAttribute(): string
    {
        if ((float) $this->precio <= 0 && ! $this->tiene_dos_precios) {
            return 'Consultar';
        }

        return $this->tiene_dos_precios ? soles($this->precio).' / '.soles($this->precio_2) : soles($this->precio);
    }
}
