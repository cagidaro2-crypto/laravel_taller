<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class RecuperarPasswordMail extends Mailable
{
    public function __construct(public string $resetLink) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Recupera tu contraseña del taller');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.recuperar-password');
    }
}
