<?php

/**
 * Comandos de consola del estudio (php artisan …).
 * - ak:owner: crea o actualiza la cuenta del titular con ADMIN_* del .env y
 *   desactiva la cuenta de prueba. Se ejecuta al instalar en el hosting y
 *   cada vez que se cambie ADMIN_PASSWORD.
 * - ak:import-photos: sube fotos a la biblioteca (mismo proceso que el panel:
 *   WebP liviano, sin GPS) y las asigna a un servicio, una promoción, un
 *   trabajo nuevo del portafolio o la galería de un trabajo.
 * - ak:backup: respaldo diario de la base, las fotos y la configuración.
 * - ak:media-variants: copias livianas de las fotos ya subidas (para la web).
 * - ak:r2-check: prueba la conexión con Cloudflare R2 (entregas de videos).
 * - ak:galleries-cleanup: cierra galerías vencidas y borra las fotos no elegidas.
 */

use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\PortfolioItem;
use App\Models\PortfolioPhoto;
use App\Models\Promotion;
use App\Services\BackupService;
use App\Services\DeliveryService;
use App\Services\GalleryService;
use App\Services\MediaService;
use App\Services\PortfolioService;
use App\Services\SettingsService;
use App\Services\TeamService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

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

/*
 * Lista JSON: [{"file": "ruta/foto.jpg", "alt": "Descripción", "category": "bodas"},
 *              {"file": "…", "alt": "…", "promotion": "Sesiones Navideñas"},
 *              {"file": "…", "alt": "…", "portfolio": {"title": "…", "category": "Bodas",
 *                "shape": "wide|tall|square", "onHome": false, "sortOrder": 20}},
 *              {"file": "…", "galleryOf": "<slug del trabajo>"}, …]
 * Una foto ya importada (mismo nombre original) no se duplica. Solo pone la
 * foto donde aún no hay una, salvo con --replace.
 */
Artisan::command('ak:import-photos {list : archivo JSON con las fotos} {--replace : reemplazar las fotos ya asignadas}', function (MediaService $media, PortfolioService $portfolio) {
    $items = json_decode((string) @file_get_contents($this->argument('list')), true);
    if (! is_array($items)) {
        $this->error('No se pudo leer la lista (JSON).');

        return 1;
    }
    foreach ($items as $item) {
        $path = (string) ($item['file'] ?? '');
        $name = basename($path);
        if (! is_file($path)) {
            $this->warn("No existe: {$path}");

            continue;
        }
        if (isset($item['galleryOf'])) {
            // Foto de la galería pública de un trabajo (una sola vez por nombre de archivo).
            $work = PortfolioItem::query()->where('slug', $item['galleryOf'])->first();
            if (! $work) {
                $this->warn("No existe el trabajo: {$item['galleryOf']}");

                continue;
            }
            $photo = PortfolioPhoto::query()->where('portfolio_item_id', $work->id)->where('original_name', $name)->first();
            $isNew = ! $photo;
            $photo ??= $portfolio->store($work, (string) file_get_contents($path), $name);
            $this->line(sprintf('%-32s %5d KB  %4d×%-4d → galería: %s%s', $name, round($photo->size_bytes / 1024), $photo->width, $photo->height, $work->title, $isNew ? '' : ' (ya estaba)'));

            continue;
        }
        $asset = MediaAsset::query()->where('original_name', $name)->first()
            ?? $media->store((string) file_get_contents($path), $name, (string) ($item['alt'] ?? ''), null);
        $url = MediaService::url($asset->file_name);
        if (isset($item['portfolio'])) {
            // Trabajo nuevo del portafolio (una sola vez por foto).
            $p = $item['portfolio'];
            $exists = PortfolioItem::query()->where('image', $url)->exists();
            if (! $exists) {
                PortfolioItem::query()->create([
                    'title' => $p['title'], 'category' => $p['category'], 'image' => $url,
                    'shape' => in_array($p['shape'] ?? '', ['tall', 'wide', 'square'], true) ? $p['shape'] : 'square',
                    'on_home' => (bool) ($p['onHome'] ?? false), 'active' => true, 'sort_order' => (int) ($p['sortOrder'] ?? 0),
                ]);
            }
            $this->line(sprintf('%-32s %5d KB  %4d×%-4d → portafolio: %s%s', $name, round($asset->size_bytes / 1024), $asset->width, $asset->height, $p['title'], $exists ? ' (ya estaba)' : ''));

            continue;
        }
        $target = isset($item['category'])
            ? Category::query()->whereKey($item['category'])
            : (isset($item['promotion']) ? Promotion::query()->where('title', $item['promotion']) : null);
        $where = $item['category'] ?? $item['promotion'] ?? 'biblioteca';
        if ($target && ! $this->option('replace')) {
            $target->where(fn ($q) => $q->whereNull('image')->orWhere('image', ''));
        }
        $done = $target ? $target->update(['image' => $url]) : 0;
        $this->line(sprintf('%-32s %5d KB  %4d×%-4d → %s%s', $name, round($asset->size_bytes / 1024), $asset->width, $asset->height, $where, $target && ! $done ? ' (ya tenía foto)' : ''));
    }

    return 0;
})->purpose('Importa fotos a la biblioteca y las asigna a servicios o promociones');

/*
 * Respaldo diario (cron del hosting): base, fotos y configuración en la
 * carpeta de respaldos, con comprobación y limpieza de copias viejas.
 */
Artisan::command('ak:backup', function (BackupService $backups) {
    try {
        $r = $backups->run();
    } catch (Throwable $e) {
        Log::error('Respaldo fallido: '.$e->getMessage());
        $this->error('Respaldo fallido: '.$e->getMessage());

        return 1;
    }
    $this->info(sprintf('Respaldo listo en %s · base %s (%d KB) · %d archivos (%d copiados, %d KB nuevos).',
        $backups->dir(), $r['database']['file'], round($r['database']['bytes'] / 1024), $r['files']['count'], $r['files']['copied'], round($r['files']['bytes'] / 1024)));

    return 0;
})->purpose('Respalda la base, las fotos y la configuración');

/*
 * Copias livianas (400, 800 y 1200 px) de las fotos de la biblioteca que aún
 * no las tienen (las subidas antes de esta mejora). No modifica ni borra las
 * originales; es seguro correrlo varias veces (scripts/publicar.sh lo hace solo).
 */
Artisan::command('ak:media-variants', function () {
    $dir = MediaService::diskDir();
    $done = 0;
    $created = 0;
    foreach (glob($dir.DIRECTORY_SEPARATOR.'*.webp') ?: [] as $path) {
        $name = basename($path);
        if (! preg_match('/^[0-9a-f-]{36}\.webp$/', $name)) {
            continue; // ya es una copia (<id>-800.webp)
        }
        $image = @imagecreatefromwebp($path);
        if (! $image) {
            $this->warn("No se pudo leer: {$name}");

            continue;
        }
        $created += MediaService::writeVariants($image, $dir, $name);
        $done++;
    }
    $this->info("Fotos revisadas: {$done}. Copias livianas nuevas: {$created}.");

    return 0;
})->purpose('Crea las copias livianas de las fotos de la biblioteca que no las tengan');

/*
 * Comprueba que la web puede leer el depósito de entregas en Cloudflare R2
 * con los datos R2_* del .env (no muestra ninguna clave).
 */
Artisan::command('ak:r2-check', function (DeliveryService $deliveries) {
    if (! $deliveries->configured()) {
        $this->error('Faltan datos R2_* en el .env (R2_ENDPOINT, R2_BUCKET, R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY).');

        return 1;
    }
    try {
        $count = $deliveries->check();
    } catch (RequestRejected $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('Conexión con R2 correcta. Depósito «'.config('ak.r2.bucket')."»: {$count} archivo(s).");

    return 0;
})->purpose('Comprueba la conexión con Cloudflare R2 (entregas)');

/*
 * Galerías: cierra las que vencieron su plazo de 3 días sin selección y
 * borra las fotos no elegidas de las cerradas hace 7 días. Las elegidas se
 * conservan. Corre cada noche por cron.
 */
Artisan::command('ak:galleries-cleanup', function (GalleryService $galleries) {
    $result = $galleries->cleanup();
    $this->info("Galerías vencidas cerradas: {$result['expired']}. Galerías limpiadas: {$result['galleries']}. Fotos borradas: {$result['photos']}.");

    return 0;
})->purpose('Cierra galerías vencidas y borra las fotos no elegidas');
