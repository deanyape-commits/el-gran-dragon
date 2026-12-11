<?php

namespace App\Mail;

use App\Models\Reserva;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso al negocio: llegó una reserva nueva con comprobante por validar. */
class ReservaNueva extends Mailable
{
    public function __construct(public Reserva $reserva) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Reserva nueva] '.$this->reserva->codigo.' · '.$this->reserva->reto->nombre.' · '.$this->reserva->fecha_texto);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reserva-nueva');
    }
}
