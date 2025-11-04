<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Date;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api', function ($request) {
            return [
                Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip()),
            ];
        });

        Gate::define('moderate', function ($user) {
         return in_array($user->rol, ['admin','moderator'], true);
        });

        // Localización para fechas (Carbon) según app.locale
        $locale = config('app.locale', 'es');
        Carbon::setLocale($locale);
        Date::setLocale($locale);

        // Rate limiters específicos
        RateLimiter::for('login', function (Request $request) {
            return [Limit::perMinute(10)->by($request->ip())];
        });
        RateLimiter::for('register', function (Request $request) {
            return [Limit::perMinute(5)->by($request->ip())];
        });
        RateLimiter::for('vote', function (Request $request) {
            $uid = optional($request->user())->id ?: $request->ip();
            return [Limit::perMinute(30)->by($uid)];
        });
        RateLimiter::for('predict', function (Request $request) {
            $uid = optional($request->user())->id ?: $request->ip();
            return [Limit::perMinute(15)->by($uid)];
        });
        // Personalizar el correo de verificación nativo
        VerifyEmail::toMailUsing(function ($notifiable, string $url) {
            return (new MailMessage)
                ->subject('Verifica tu correo en ' . config('app.name'))
                ->markdown('mail.verify-email', [
                    'verifyUrl' => $url,
                    'user'      => $notifiable,
                ]);
        });

    }
}
