<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Local extends Model
{
    protected $table = 'locales';

    protected $fillable = ['nombre', 'direccion', 'horario', 'maps_url', 'maps_embed', 'retos', 'orden'];

    protected $casts = ['retos' => 'boolean'];

    protected static function booted(): void
    {
        // Mantiene sincronizada la "dirección principal" que usan los documentos legales y Google
        $sincronizar = fn () => self::sincronizarPrincipal();
        static::saved($sincronizar);
        static::deleted($sincronizar);
    }

    public function scopeOrdenados(Builder $q): Builder
    {
        return $q->orderBy('orden')->orderBy('id');
    }

    /** Marca este local como el único donde se hacen los retos. */
    public function marcarParaRetos(): void
    {
        DB::transaction(function () {
            self::where('id', '!=', $this->id)->update(['retos' => false]);
            $this->update(['retos' => true]);
        });
    }

    /** Garantiza que siempre haya un local de retos y actualiza la dirección principal. */
    public static function sincronizarPrincipal(): void
    {
        if (self::exists() && ! self::where('retos', true)->exists()) {
            self::ordenados()->first()->updateQuietly(['retos' => true]);
        }

        $principal = self::ordenados()->first();
        Ajuste::guardar([
            'direccion' => $principal?->direccion ?? '',
            'maps_url' => $principal?->maps_url ?? '',
        ]);
    }
}
