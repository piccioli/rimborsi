<?php

namespace Tests\Feature;

use App\Mail\EsempioLayoutMail;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailLayoutTest extends TestCase
{
    public function test_shared_layout_renders_brand_header_and_footer(): void
    {
        $html = (new EsempioLayoutMail('Mario Rossi'))->render();

        $this->assertStringContainsString(config('rimborsi.brand.nome'), $html);
        $this->assertStringContainsString('Mario Rossi', $html);
    }

    public function test_example_mailable_can_be_sent(): void
    {
        Mail::fake();

        Mail::to('destinatario@example.com')->send(new EsempioLayoutMail('Mario Rossi'));

        Mail::assertSent(EsempioLayoutMail::class, function (EsempioLayoutMail $mail) {
            return $mail->nomeDestinatario === 'Mario Rossi'
                && $mail->envelope()->subject === 'Email di esempio — Layout Montagna Servizi';
        });
    }
}
