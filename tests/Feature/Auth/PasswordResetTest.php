<?php

namespace Tests\Feature\Auth;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $this->get('/forgot-password')->assertSuccessful();
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_requesting_a_reset_link_for_an_unknown_email_gives_the_same_response(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', ['email' => 'nessuno@example.com']);

        $response->assertSessionHas('status');
    }

    public function test_reset_password_email_uses_the_montagna_servizi_layout(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $mail = $notification->toMail($user);

            $this->assertInstanceOf(ResetPasswordMail::class, $mail);
            $this->assertTrue($mail->user->is($user));
            $this->assertStringContainsString(config('rimborsi.brand.nome'), $mail->render());

            return true;
        });
    }

    public function test_reset_password_notification_can_actually_be_delivered(): void
    {
        // Nessun fake qui, di proposito: Notification::fake()/toMail() diretto
        // non passano dalla vera pipeline di invio e non avrebbero rilevato
        // che ResetPasswordMail, restituita da una Notification a MailChannel,
        // deve auto-indirizzarsi (vedi commento in ResetPasswordMail::envelope) —
        // altrimenti Symfony solleva "An email must have a To/Cc/Bcc header."
        // in produzione/Mailpit pur avendo Mail::fake() o i test precedenti verdi.
        $user = User::factory()->create();

        $user->notify(new ResetPassword('un-token-qualsiasi'));

        $this->assertTrue(true);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) {
            $this->get('/reset-password/'.$notification->token)->assertSuccessful();

            return true;
        });
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'nuova-password',
                'password_confirmation' => 'nuova-password',
            ]);

            $response->assertRedirect(route('login'));
            $this->assertTrue(Hash::check('nuova-password', $user->fresh()->password));

            return true;
        });
    }
}
