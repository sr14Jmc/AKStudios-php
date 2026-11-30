<?php

/**
 * Arranque de la aplicación: ajustes globales que valen en todas partes.
 */

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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
        // MySQL 5.7 del hosting: índices de texto de 191 caracteres como máximo (utf8mb4).
        Schema::defaultStringLength(191);

        // Límites de intentos por visitante, cada formulario con su propio contador
        // (con "throttle:10,1" todas las rutas compartirían el mismo).
        RateLimiter::for('web-requests', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('booking-lookup', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('availability', fn (Request $r) => Limit::perMinute(60)->by($r->ip()));
        // Corazones de la galería: un cliente puede marcar muchas fotos seguidas.
        RateLimiter::for('gallery-picks', fn (Request $r) => Limit::perMinute(240)->by($r->ip()));
        // Ingreso al panel: 5 intentos por minuto por correo y equipo.
        RateLimiter::for('panel-login', fn (Request $r) => Limit::perMinute(5)
            ->by(strtolower((string) $r->input('email')).'|'.$r->ip())
            ->response(fn () => back()->withInput($r->only('email'))->with('error', 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.')));
    }
}
