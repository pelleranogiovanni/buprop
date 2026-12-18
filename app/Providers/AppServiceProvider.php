<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use App\Http\Responses\VerifyEmailResponse;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(VerifyEmailResponseContract::class, VerifyEmailResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Política de contraseñas del TFG (HU-001 CA2): 8+ caracteres, mayúscula, minúscula, número y especial.
        Password::defaults(fn () => Password::min(8)->mixedCase()->numbers()->symbols());

        VerifyEmail::toMailUsing(fn (object $notifiable, string $url) => (new MailMessage)
            ->subject('Activá tu cuenta de BuProp')
            ->greeting('¡Hola, '.$notifiable->name.'!')
            ->line('Gracias por registrarte en BuProp. Para activar tu cuenta, confirmá tu email con el botón de abajo.')
            ->action('Confirmar mi email', $url)
            ->line('El enlace vence en 60 minutos. Si no creaste una cuenta, podés ignorar este mensaje.')
            ->salutation('Saludos, el equipo de BuProp'));
    }
}
