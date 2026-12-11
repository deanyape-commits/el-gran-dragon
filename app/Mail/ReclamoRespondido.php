<?php

namespace App\Mail;

use App\Models\Reclamo;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReclamoRespondido extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Reclamo $reclamo) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Respuesta a tu hoja de reclamación N.° '.$this->reclamo->numero.' — El Gran Dragón');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.reclamo-respondido');
    }
}
