<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable di esempio usata per verificare visivamente (in Mailpit) il
 * layout email condiviso di Montagna Servizi. Serve anche da riferimento
 * per le future Mailable del progetto: usa `emails.esempio`, che a sua
 * volta compone `<x-email.layout>`.
 */
class EsempioLayoutMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nomeDestinatario,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Email di esempio — Layout Montagna Servizi',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.esempio',
            with: [
                'nomeDestinatario' => $this->nomeDestinatario,
                'subject' => $this->envelope()->subject,
            ],
        );
    }
}
