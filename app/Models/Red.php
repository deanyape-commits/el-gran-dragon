<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Red extends Model
{
    protected $table = 'redes';

    /** Redes disponibles: clave => [nombre, ícono Tabler, color de marca]. */
    public const TIPOS = [
        'facebook' => ['Facebook', 'brand-facebook', '#1877f2'],
        'instagram' => ['Instagram', 'brand-instagram', '#e1306c'],
        'tiktok' => ['TikTok', 'brand-tiktok', '#000000'],
        'youtube' => ['YouTube', 'brand-youtube', '#ff0000'],
        'x' => ['X (Twitter)', 'brand-x', '#000000'],
        'threads' => ['Threads', 'brand-threads', '#000000'],
        'linkedin' => ['LinkedIn', 'brand-linkedin', '#0a66c2'],
        'pinterest' => ['Pinterest', 'brand-pinterest', '#e60023'],
        'telegram' => ['Telegram', 'brand-telegram', '#26a5e4'],
        'spotify' => ['Spotify', 'brand-spotify', '#1db954'],
        'twitch' => ['Twitch', 'brand-twitch', '#9146ff'],
        'google_maps' => ['Google Maps (reseñas)', 'brand-google-maps', '#34a853'],
        'web' => ['Otra página web', 'world', '#ff7a00'],
    ];

    protected $fillable = ['tipo', 'url', 'orden'];

    public function getNombreAttribute(): string
    {
        return self::TIPOS[$this->tipo][0] ?? ucfirst($this->tipo);
    }

    public function getIconoAttribute(): string
    {
        return self::TIPOS[$this->tipo][1] ?? 'world';
    }

    public function getColorAttribute(): string
    {
        return self::TIPOS[$this->tipo][2] ?? '#ff7a00';
    }
}
