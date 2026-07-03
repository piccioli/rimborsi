<?php

namespace App\Support;

class MailRouter
{
    /**
     * Ambienti nei quali l'invio email deve essere sempre intercettato da Mailpit,
     * indipendentemente da cosa sia configurato in MAIL_HOST/MAIL_USERNAME/MAIL_PASSWORD.
     */
    public static function ambientiConMailpitForzato(): array
    {
        return ['local', 'dev', 'uat'];
    }

    public static function deveForzareMailpit(string $ambiente): bool
    {
        return in_array($ambiente, self::ambientiConMailpitForzato(), true);
    }

    /**
     * Punto centrale di instradamento email per ambiente: in Locale/DEV/UAT forza
     * il mailer smtp verso Mailpit (nessun invio esterno possibile anche se .env
     * contiene per errore credenziali SMTP reali); in PROD non tocca nulla, quindi
     * si applicano le variabili .env (SMTP Gmail dedicato).
     */
    public static function applica(string $ambiente): void
    {
        if (! self::deveForzareMailpit($ambiente)) {
            return;
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => null,
            'mail.mailers.smtp.host' => config('rimborsi.mail.mailpit_host'),
            'mail.mailers.smtp.port' => config('rimborsi.mail.mailpit_port'),
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
        ]);
    }
}
