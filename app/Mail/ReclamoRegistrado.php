<?php

namespace App\Mail;

use App\Models\Reclamo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReclamoRegistrado extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reclamo $reclamo, public bool $paraNegocio = false) {}

    public function envelope(): Envelope
    {
        $prefijo = $this->paraNegocio ? '[Nuevo] ' : '';

        return new Envelope(subject: $prefijo.'Hoja de reclamación N.° '.$this->reclamo->numero.' — El Gran Dragón');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reclamo-registrado');
    }
}
