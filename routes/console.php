<?php

/**
 * Comandos de consola del estudio (php artisan …).
 * - ak:owner: crea o actualiza la cuenta del titular con ADMIN_* del .env y
 *   desactiva la cuenta de prueba. Se ejecuta al instalar en el hosting y
 *   cada vez que se cambie ADMIN_PASSWORD.
 */

use App\Services\SettingsService;
use App\Services\TeamService;
use Illuminate\Support\Facades\Artisan;

Artisan::command('ak:owner', function (TeamService $team, SettingsService $settings) {
    try {
        $owner = $team->ensureOwner($settings);
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info("Cuenta del titular lista: {$owner->email}. La cuenta de prueba quedó desactivada.");

    return 0;
})->purpose('Crea o actualiza la cuenta del titular (ADMIN_* del .env)');
