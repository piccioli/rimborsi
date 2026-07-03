<?php

namespace Tests\Feature;

use App\Support\MailRouter;
use Tests\TestCase;

class MailRoutingTest extends TestCase
{
    public function test_forza_instradamento_verso_mailpit_in_locale_dev_uat(): void
    {
        foreach (['local', 'dev', 'uat'] as $ambiente) {
            config([
                'mail.mailers.smtp.host' => 'smtp.gmail.com',
                'mail.mailers.smtp.port' => 587,
                'mail.mailers.smtp.username' => 'produzione@gmail.com',
                'mail.mailers.smtp.password' => 'segreto',
            ]);

            MailRouter::applica($ambiente);

            $this->assertSame('smtp', config('mail.default'));
            $this->assertSame(config('rimborsi.mail.mailpit_host'), config('mail.mailers.smtp.host'));
            $this->assertSame(config('rimborsi.mail.mailpit_port'), config('mail.mailers.smtp.port'));
            $this->assertNull(config('mail.mailers.smtp.username'));
            $this->assertNull(config('mail.mailers.smtp.password'));
        }
    }

    public function test_non_modifica_la_configurazione_smtp_in_produzione(): void
    {
        config([
            'mail.mailers.smtp.host' => 'smtp.gmail.com',
            'mail.mailers.smtp.port' => 587,
            'mail.mailers.smtp.username' => 'produzione@gmail.com',
            'mail.mailers.smtp.password' => 'segreto',
        ]);

        MailRouter::applica('production');

        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('produzione@gmail.com', config('mail.mailers.smtp.username'));
        $this->assertSame('segreto', config('mail.mailers.smtp.password'));
    }

    public function test_gli_ambienti_con_mailpit_forzato_sono_esattamente_locale_dev_uat(): void
    {
        $this->assertSame(['local', 'dev', 'uat'], MailRouter::ambientiConMailpitForzato());
        $this->assertFalse(MailRouter::deveForzareMailpit('production'));
        $this->assertFalse(MailRouter::deveForzareMailpit('testing'));
    }
}
