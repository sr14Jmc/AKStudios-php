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

    /**
     * Carpetas de archivos subidos. Vacío = la de siempre:
     * - media_dir: fotos de la web (public/uploads/media);
     * - galleries_dir: galerías privadas (storage/app/galleries, no pública);
     * - portfolio_dir: galerías públicas del portafolio (public/uploads/portfolio);
     * - news_dir: galerías de Actualidad AK (public/uploads/actualidad).
     */
    'media_dir' => env('AK_MEDIA_DIR', ''),
    'galleries_dir' => env('AK_GALLERIES_DIR', ''),
    'portfolio_dir' => env('AK_PORTFOLIO_DIR', ''),
    'news_dir' => env('AK_NEWS_DIR', ''),

    /**
     * Respaldos (php artisan ak:backup): carpeta fuera de la web. Vacío =
     * storage/respaldos (PC). En el hosting: ~/respaldos/akstudios.
     */
    'backup_dir' => env('AK_BACKUP_DIR', ''),
    'mysqldump' => env('AK_MYSQLDUMP', 'mysqldump'),
    // Fotos de la web que se respaldan (vacío = public/uploads).
    'uploads_dir' => env('AK_UPLOADS_DIR', ''),

    /**
     * Entregas de videos y archivos grandes por Cloudflare R2 (depósito
     * privado). La llave de la web es de SOLO LECTURA: lista la carpeta de
     * cada reserva y firma enlaces de descarga temporales. Los archivos se
     * borran solos en R2 a los `delivery_days` días (regla del depósito).
     * Vacío = entregas desactivadas.
     */
    'r2' => [
        'endpoint' => rtrim((string) env('R2_ENDPOINT', ''), '/'),
        'bucket' => env('R2_BUCKET', 'ak-entregas'),
        'key' => env('R2_ACCESS_KEY_ID', ''),
        'secret' => env('R2_SECRET_ACCESS_KEY', ''),
        'delivery_days' => (int) env('R2_DELIVERY_DAYS', 14),
    ],

    /** Largo mínimo de las contraseñas del equipo (SPEC cap. 38). */
    'min_password' => 12,
];
