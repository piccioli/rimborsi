<?php

namespace App\Providers;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use App\Support\MailRouter;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        MailRouter::applica($this->app->environment());

        // Il flusso di reset password resta quello standard di Laravel
        // (token, password_reset_tokens, Password::sendResetLink/reset);
        // qui sostituiamo solo il template email con quello brandizzato
        // Montagna Servizi (US-004), invece del MailMessage generico.
        ResetPassword::toMailUsing(function (User $user, string $token) {
            $resetUrl = url(route('password.reset', [
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ], false));

            return new ResetPasswordMail($user, $resetUrl);
        });
    }
}
