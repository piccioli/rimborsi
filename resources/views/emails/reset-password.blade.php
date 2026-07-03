<x-email.layout :subject="$subject">
    <p style="margin-top:0;">Ciao {{ $user->nome }},</p>
    <p>Hai richiesto di reimpostare la password del tuo account {{ config('rimborsi.brand.nome') }}. Clicca sul pulsante qui sotto per sceglierne una nuova.</p>
    <p style="text-align:center; margin:32px 0;">
        <a href="{{ $resetUrl }}" style="background-color:#1b4332; color:#ffffff; padding:12px 24px; border-radius:6px; text-decoration:none; font-weight:bold;">
            Reimposta la password
        </a>
    </p>
    <p>Se non hai richiesto tu il reset, ignora semplicemente questa email: la tua password resterà invariata.</p>
    <p>Cordiali saluti,<br>{{ config('rimborsi.brand.nome') }}</p>
</x-email.layout>
