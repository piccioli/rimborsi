<x-email.layout :subject="$subject">
    <p style="margin-top:0;">Ciao {{ $nomeDestinatario }},</p>
    <p>Questa e' un'email di esempio che dimostra il layout condiviso con header e footer {{ config('rimborsi.brand.nome') }}, riutilizzabile da qualsiasi Mailable dell'app Gestione Rimborsi.</p>
    <p>Cordiali saluti,<br>{{ config('rimborsi.brand.nome') }}</p>
</x-email.layout>
