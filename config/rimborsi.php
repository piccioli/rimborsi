<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tariffa chilometrica di default
    |--------------------------------------------------------------------------
    |
    | Valore di bootstrap (EUR/km) usato per calcolare i rimborsi chilometrici.
    | Un admin puo' aggiornarlo a runtime da Filament (US-008); il valore
    | effettivo verra' letto dalle impostazioni applicative, non da questa
    | costante, non appena tale funzionalita' sara' implementata.
    |
    */
    'tariffa_km_default' => (float) env('RIMBORSI_TARIFFA_KM_DEFAULT', 0.42),

    /*
    |--------------------------------------------------------------------------
    | Dimensione massima upload documenti (MB)
    |--------------------------------------------------------------------------
    */
    'upload_max_mb' => (int) env('RIMBORSI_UPLOAD_MAX_MB', 10),

    /*
    |--------------------------------------------------------------------------
    | Affidabilità minima estrazione AI documenti (US-016)
    |--------------------------------------------------------------------------
    |
    | Soglia (0-1) sotto la quale un'estrazione AI riuscita viene comunque
    | trattata come non attendibile: la schermata di revisione dati mostra i
    | campi vuoti/editabili invece di precompilarli con un valore incerto.
    |
    */
    'affidabilita_minima' => (float) env('RIMBORSI_AFFIDABILITA_MINIMA', 0.5),

    /*
    |--------------------------------------------------------------------------
    | Brand Montagna Servizi (header/footer email)
    |--------------------------------------------------------------------------
    |
    | Dati mostrati nell'header e nel footer del layout email condiviso
    | (resources/views/layouts/email.blade.php), riutilizzato da qualsiasi
    | Mailable del progetto.
    |
    */
    'brand' => [
        'nome' => env('RIMBORSI_BRAND_NOME', 'Montagna Servizi SCPA'),
        'indirizzo' => env('RIMBORSI_BRAND_INDIRIZZO'),
        'email' => env('RIMBORSI_BRAND_EMAIL'),
        'telefono' => env('RIMBORSI_BRAND_TELEFONO'),
        'logo_url' => env('RIMBORSI_BRAND_LOGO_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Instradamento email per ambiente
    |--------------------------------------------------------------------------
    |
    | Host/porta Mailpit usati da App\Support\MailRouter per forzare
    | l'intercettazione delle email in Locale/DEV/UAT (US-005), a prescindere
    | da cosa sia configurato in MAIL_HOST/MAIL_USERNAME/MAIL_PASSWORD.
    | In PROD questi valori non vengono usati: si applica la configurazione
    | SMTP Gmail definita dalle variabili MAIL_* standard.
    |
    */
    'mail' => [
        'mailpit_host' => env('MAIL_MAILPIT_HOST', 'mailpit'),
        'mailpit_port' => (int) env('MAIL_MAILPIT_PORT', 1025),
    ],

];
