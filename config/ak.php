<?php

/**
 * Ajustes propios de AK JhamilMc Studios que vienen del archivo .env.
 *
 * - owner: cuenta del titular en producción (ADMIN_*). Su cuenta no la
 *   cambia otro administrador desde Equipo, y `php artisan ak:owner` la crea
 *   o actualiza y desactiva la cuenta de prueba.
 */

return [
    'owner' => [
        'email' => strtolower(trim((string) env('ADMIN_EMAIL', ''))),
        'name' => env('ADMIN_NAME', 'Titular'),
        'password' => env('ADMIN_PASSWORD', ''),
    ],

    /** Largo mínimo de las contraseñas del equipo (SPEC cap. 38). */
    'min_password' => 12,
];
