<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable per il link di reset password (US-009), costruita sullo stesso
 * schema di App\Mail\EsempioLayoutMail: usa `emails.reset-password`, che
 * compone `<x-email.layout>` per header/footer Montagna Servizi (US-004).
 */
class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $resetUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            // Necessario esplicitamente qui: a differenza di una MailMessage,
            // quando una Notification restituisce una Mailable da toMail(),
            // Illuminate\Notifications\Channels\MailChannel la invia con
            // $message->send($mailer) SENZA aggiungere automaticamente il
            // destinatario del notifiable (lo fa solo per le MailMessage).
            to: [$this->user->email],
            subject: 'Reimposta la tua password',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reset-password',
            with: [
                'user' => $this->user,
                'resetUrl' => $this->resetUrl,
                'subject' => $this->envelope()->subject,
            ],
        );
    }
}
