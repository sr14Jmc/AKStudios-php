<?php

/**
 * Arranque de la aplicación: ajustes globales que valen en todas partes.
 */

namespace App\Providers;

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
    }
}
