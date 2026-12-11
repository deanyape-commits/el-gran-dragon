<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Reserva extends Model
{
    /** Porcentaje del costo que se paga como adelanto al reservar. */
    public const PORCENTAJE_ADELANTO = 50;

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'confirmada' => 'Confirmada',
        'lista' => 'Verificado · Listo para el reto',
        'completada' => 'Completada',
        'rechazada' => 'Rechazada',
        'no_asistio' => 'No asistió',
    ];

    /** Estados que ocupan un cupo en la agenda. */
    public const ESTADOS_ACTIVOS = ['pendiente', 'confirmada', 'lista'];

    /** Cómo puede pagar el cliente el adelanto desde la web. */
    public const METODOS_ADELANTO = [
        'yape' => 'Yape',
        'plin' => 'Plin',
        'transferencia' => 'Transferencia bancaria',
    ];

    /** Cómo puede pagar el saldo al llegar al local. */
    public const METODOS_PAGO = [
        'efectivo' => 'Efectivo',
        'yape' => 'Yape',
        'plin' => 'Plin',
        'transferencia' => 'Transferencia',
        'tarjeta' => 'Tarjeta',
    ];

    protected $fillable = [
        'reto_id', 'nombres', 'apellidos', 'celular', 'dni', 'fecha', 'hora',
        'monto_total', 'adelanto', 'adelanto_metodo', 'comprobante', 'estado', 'resultado',
        'tiempo_logrado', 'nota_admin', 'acepta_bases', 'acepta_privacidad', 'acepta_publicar', 'confirmada_at',
        'saldo_pagado_at', 'saldo_metodo', 'saldo_comprobante', 'saldo_reportado_at', 'saldo_rechazo',
    ];

    protected $casts = [
        'fecha' => 'date',
        'confirmada_at' => 'datetime',
        'saldo_pagado_at' => 'datetime',
        'saldo_reportado_at' => 'datetime',
        'acepta_bases' => 'boolean',
        'acepta_privacidad' => 'boolean',
        'acepta_publicar' => 'boolean',
        'monto_total' => 'decimal:2',
        'adelanto' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Reserva $r) {
            $r->token ??= (string) Str::uuid();
        });

        static::created(function (Reserva $r) {
            $r->codigo = 'EGD-'.str_pad((string) $r->id, 4, '0', STR_PAD_LEFT);
            $r->saveQuietly();
        });
    }

    public function reto(): BelongsTo
    {
        return $this->belongsTo(Reto::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }

    /** Nombre para mostrar en público: "Miguel P." */
    public function getNombrePublicoAttribute(): string
    {
        $nombre = strtok(trim($this->nombres), ' ') ?: $this->nombres;
        $inicial = mb_strtoupper(mb_substr(trim($this->apellidos), 0, 1));

        return trim($nombre.($inicial ? " {$inicial}." : ''));
    }

    public function getSaldoAttribute(): float
    {
        return (float) $this->monto_total - (float) $this->adelanto;
    }

    public function getPagadoCompletoAttribute(): bool
    {
        return $this->saldo_pagado_at !== null;
    }

    /** Monto efectivamente cobrado hasta ahora. */
    public function getTotalPagadoAttribute(): float
    {
        return (float) $this->adelanto + ($this->pagado_completo ? $this->saldo : 0);
    }

    /** El cliente envió desde la web el comprobante del saldo y el restaurante aún no lo verifica. */
    public function getSaldoPorVerificarAttribute(): bool
    {
        return $this->estado === 'confirmada' && $this->saldo_reportado_at !== null && $this->saldo_pagado_at === null;
    }

    /** ¿Puede el cliente pagar ahora el saldo desde la web? Desde el día del reto, con el adelanto ya validado. */
    public function getPuedePagarSaldoAttribute(): bool
    {
        return $this->estado === 'confirmada' && ! $this->saldo_por_verificar && $this->fecha->lte(today());
    }

    public function getSaldoComprobanteEsPdfAttribute(): bool
    {
        return str_ends_with(strtolower((string) $this->saldo_comprobante), '.pdf');
    }

    /** Firma corta del estado del pago: cambia cuando el cliente paga o el restaurante verifica (para actualizar en vivo). */
    public function getFirmaEstadoAttribute(): string
    {
        return substr(md5($this->estado.'|'.$this->saldo_reportado_at.'|'.$this->saldo_pagado_at.'|'.$this->saldo_rechazo.'|'.$this->confirmada_at), 0, 12);
    }

    /** Mensaje de WhatsApp cuando el restaurante verifica el pago del saldo. */
    public function mensajeSaldoVerificado(): string
    {
        return "¡{$this->nombres}, tu pago está completo! ✅ Reserva {$this->codigo}: verificado y listo para el reto {$this->reto->nombre}. ¡A vencer al Dragón! 🔥\n\n"
            .'Tu reserva: '.enlace_publico('reservas.confirmacion', $this->token);
    }

    public function getSaldoMetodoTextoAttribute(): string
    {
        return self::METODOS_PAGO[$this->saldo_metodo] ?? '—';
    }

    public function getAdelantoMetodoTextoAttribute(): string
    {
        return self::METODOS_ADELANTO[$this->adelanto_metodo] ?? '—';
    }

    public function getComprobanteEsPdfAttribute(): bool
    {
        return str_ends_with(strtolower((string) $this->comprobante), '.pdf');
    }

    public function getEstadoTextoAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    /** Clase CSS del badge según el estado. */
    public function getEstadoClaseAttribute(): string
    {
        return match ($this->estado) {
            'pendiente' => 'b-pend',
            'confirmada' => 'b-conf',
            'lista' => 'b-lista',
            'completada' => 'b-comp',
            default => 'b-rech',
        };
    }

    public function getFechaTextoAttribute(): string
    {
        return ucfirst($this->fecha->translatedFormat('D j M')).' · '.hora_ampm($this->hora);
    }

    public function mensajeConfirmacion(): string
    {
        return "¡Hola {$this->nombres}! 🔥 Tu reserva {$this->codigo} en El Gran Dragón está CONFIRMADA.\n\n"
            ."Reto: {$this->reto->nombre}\n"
            .'Fecha: '.$this->fecha->translatedFormat('l j \d\e F')."\n"
            .'Hora: '.hora_ampm($this->hora)."\n"
            .$this->lineaLugar()
            .'Adelanto recibido (50%): '.soles($this->adelanto)."\n"
            .'Saldo a pagar al llegar (50%): '.soles($this->saldo)."\n\n"
            .'Llega con 10 minutos de anticipación. Al llegar, paga el saldo con Yape o Plin desde este enlace y quedas listo para el reto:'."\n"
            .enlace_publico('reservas.confirmacion', $this->token)."\n\n"
            .'¡Te esperamos!';
    }

    /** "Lugar: Local Centro — Av. ...\n" (vacío si no hay dirección registrada). */
    private function lineaLugar(): string
    {
        $local = Ajuste::localRetos();
        if (! $local || ! $local['direccion']) {
            return '';
        }

        return 'Lugar: '.(Ajuste::variosLocales() ? $local['nombre'].' — ' : '').$local['direccion']."\n"
            .($local['maps_url'] ? 'Cómo llegar: '.$local['maps_url']."\n" : '');
    }

    public function mensajeRechazo(): string
    {
        return "Hola {$this->nombres}, no pudimos validar el pago de tu reserva {$this->codigo} en El Gran Dragón."
            .($this->nota_admin ? "\nMotivo: {$this->nota_admin}" : '')
            ."\nEscríbenos para ayudarte a resolverlo.";
    }
}
