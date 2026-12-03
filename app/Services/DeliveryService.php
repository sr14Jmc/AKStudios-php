<?php

/**
 * Entregas de videos y archivos grandes por Cloudflare R2.
 *
 * Cómo funciona (los archivos NUNCA pasan por el hosting):
 * 1. El estudio sube los archivos desde su PC a R2, a la carpeta con el
 *    código de la reserva: ak-entregas/AK-261201-001/… (scripts/subir-entrega.sh).
 * 2. En el panel, la ficha de la reserva lista esa carpeta y el estudio
 *    publica la entrega en Mi Espacio AK.
 * 3. El cliente pulsa «Descargar»: la web firma un enlace temporal
 *    (LINK_HOURS) y su navegador baja el archivo directo desde R2.
 * 4. R2 borra cada archivo a los `ak.r2.delivery_days` días de subido (regla
 *    del depósito); la web muestra hasta cuándo está disponible.
 *
 * La llave de la web es de solo lectura. Solo se puede descargar lo que está
 * en la carpeta de esa reserva (el nombre pedido se busca en el listado).
 */

namespace App\Services;

use App\Exceptions\RequestRejected;
use App\Models\DeliveryDownload;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Support\S3Signer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DeliveryService
{
    /** Horas que dura un enlace de descarga (si se corta, se pide otro). */
    public const LINK_HOURS = 12;

    /** Minutos que se recuerda el listado de una carpeta. */
    private const CACHE_MINUTES = 2;

    /** Días antes del borrado en que se avisa "por vencer". */
    public const SOON_DAYS = 3;

    public function __construct(private RequestService $requests) {}

    /** ¿Están completos los datos de R2 en el .env? */
    public function configured(): bool
    {
        $c = config('ak.r2');

        return ($c['endpoint'] ?? '') !== '' && ($c['bucket'] ?? '') !== '' && ($c['key'] ?? '') !== '' && ($c['secret'] ?? '') !== '';
    }

    /** Carpeta de la reserva en el depósito: "AK-261201-001/". */
    public static function folder(ReservationRequest $r): string
    {
        return $r->code.'/';
    }

    /**
     * Archivos de la carpeta de la reserva, por nombre.
     *
     * @return list<array{key: string, name: string, size: int, uploadedAt: CarbonImmutable, expiresAt: CarbonImmutable, soon: bool}>
     *
     * @throws RequestRejected si R2 no responde
     */
    public function files(ReservationRequest $r, bool $fresh = false): array
    {
        if (! $this->configured()) {
            return [];
        }
        $cacheKey = 'delivery:'.$r->code;
        if ($fresh) {
            Cache::forget($cacheKey);
        }
        $rows = Cache::remember($cacheKey, now()->addMinutes(self::CACHE_MINUTES), fn () => $this->fetch(self::folder($r)));
        $days = (int) config('ak.r2.delivery_days', 14);
        $now = CarbonImmutable::now();

        return array_map(function (array $row) use ($days, $now) {
            $uploaded = CarbonImmutable::parse($row['uploadedAt']);
            $expires = $uploaded->addDays($days);

            return $row + ['uploadedAt' => $uploaded, 'expiresAt' => $expires, 'soon' => $expires->lessThan($now->addDays(self::SOON_DAYS))];
        }, $rows);
    }

    /**
     * Lo que ve el cliente: null si no hay entrega publicada (o R2 no está
     * configurado); si R2 falla, la lista viene vacía con `error`.
     *
     * @return array{files: list<array<string, mixed>>, error: bool}|null
     */
    public function forClient(ReservationRequest $r): ?array
    {
        if (! $this->configured() || ! $r->delivery_published_at) {
            return null;
        }
        try {
            return ['files' => $this->files($r), 'error' => false];
        } catch (RequestRejected) {
            return ['files' => [], 'error' => true];
        }
    }

    /**
     * Lo que muestra la ficha de la reserva en el panel. Si R2 falla, la
     * ficha se ve igual con el aviso en `error`.
     *
     * @return array{configured: bool, published: bool, files: list<array<string, mixed>>, downloads: array<string, mixed>, error: ?string, folder: string}
     */
    public function forPanel(ReservationRequest $r): array
    {
        $data = ['configured' => $this->configured(), 'published' => (bool) $r->delivery_published_at, 'files' => [], 'downloads' => [], 'error' => null, 'folder' => self::folder($r)];
        if (! $data['configured']) {
            return $data;
        }
        try {
            $data['files'] = $this->files($r);
        } catch (RequestRejected $e) {
            $data['error'] = $e->getMessage();
        }
        $data['downloads'] = $this->clientDownloads($r);

        return $data;
    }

    /** Publica u oculta la entrega en Mi Espacio AK (queda en el historial). */
    public function publish(ReservationRequest $r, bool $on, ?User $user): void
    {
        if ((bool) $r->delivery_published_at === $on) {
            return;
        }
        $r->update(['delivery_published_at' => $on ? now() : null]);
        $this->requests->recordEvent('reservation', $r->id, $r->status, $r->status,
            $on ? 'Entrega de archivos publicada en Mi Espacio AK.' : 'Entrega de archivos oculta del cliente.', $user?->id);
    }

    /**
     * Enlace temporal para descargar un archivo de la carpeta de la reserva
     * (y anota la descarga). Null si ese archivo no está en la carpeta.
     *
     * @param  string  $by  "cliente" o "equipo"
     *
     * @throws RequestRejected si R2 no responde
     */
    public function downloadUrl(ReservationRequest $r, string $name, string $by): ?string
    {
        $file = collect($this->files($r))->firstWhere('name', $name);
        if (! $file) {
            return null;
        }
        DeliveryDownload::query()->create(['reservation_id' => $r->id, 'object_key' => $file['key'], 'by' => $by]);
        $c = config('ak.r2');

        return $this->signer()->presign('GET', $c['endpoint'], '/'.$c['bucket'].'/'.$file['key'], self::LINK_HOURS * 3600, [
            'response-content-disposition' => self::disposition(basename($file['name'])),
        ], now()->getTimestamp());
    }

    /**
     * Descargas por archivo: cuántas hizo el cliente y la última.
     *
     * @return array<string, array{count: int, last: ?CarbonImmutable}>
     */
    public function clientDownloads(ReservationRequest $r): array
    {
        $out = [];
        $rows = DeliveryDownload::query()->where('reservation_id', $r->id)->where('by', 'cliente')
            ->selectRaw('object_key, count(*) as n, max(created_at) as last')->groupBy('object_key')->get();
        foreach ($rows as $row) {
            $out[$row->object_key] = ['count' => (int) $row->n, 'last' => $row->last ? CarbonImmutable::parse($row->last) : null];
        }

        return $out;
    }

    /**
     * Comprueba la conexión con R2 (php artisan ak:r2-check): cuántos
     * archivos hay en todo el depósito.
     *
     * @throws RequestRejected si R2 no responde o la llave no sirve
     */
    public function check(): int
    {
        return count($this->fetch(''));
    }

    /** Tamaño para personas: "850 MB", "4,2 GB". */
    public static function size(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return ($i >= 3 ? number_format($value, 1, ',', '.') : (string) round($value)).' '.$units[$i];
    }

    /** Cabecera para que el navegador guarde el archivo con su nombre (también con tildes). */
    public static function disposition(string $name): string
    {
        $ascii = str_replace(['"', '\\'], '', Str::ascii($name)) ?: 'archivo';

        return 'attachment; filename="'.$ascii.'"; filename*=UTF-8\'\''.rawurlencode($name);
    }

    /**
     * Lista una carpeta del depósito (ListObjectsV2, de 1000 en 1000).
     *
     * @return list<array{key: string, name: string, size: int, uploadedAt: string}>
     *
     * @throws RequestRejected
     */
    private function fetch(string $prefix): array
    {
        $c = config('ak.r2');
        $path = '/'.$c['bucket'];
        $rows = [];
        $token = null;
        do {
            $query = ['list-type' => '2', 'prefix' => $prefix] + ($token ? ['continuation-token' => $token] : []);
            try {
                $response = Http::withHeaders($this->signer()->headers('GET', $c['endpoint'], $path, $query, time: now()->getTimestamp()))
                    ->timeout(15)->get($c['endpoint'].S3Signer::encodePath($path).'?'.S3Signer::canonicalQuery($query));
            } catch (\Throwable $e) {
                report($e);
                throw new RequestRejected('STORAGE_UNAVAILABLE', 502, 'No pudimos conectar con el almacenamiento de entregas. Inténtalo en unos minutos.');
            }
            if (! $response->successful()) {
                report(new \RuntimeException('R2 respondió '.$response->status().': '.mb_substr($response->body(), 0, 300)));
                throw new RequestRejected('STORAGE_UNAVAILABLE', 502, 'El almacenamiento de entregas no respondió bien (revisa la llave R2 del .env).');
            }
            $xml = new \DOMDocument;
            @$xml->loadXML($response->body(), LIBXML_NONET);
            foreach ($xml->getElementsByTagName('Contents') as $node) {
                $key = $node->getElementsByTagName('Key')->item(0)?->textContent ?? '';
                if ($key === '' || str_ends_with($key, '/')) {
                    continue; // marcador de carpeta
                }
                $rows[] = [
                    'key' => $key,
                    'name' => substr($key, strlen($prefix)),
                    'size' => (int) ($node->getElementsByTagName('Size')->item(0)?->textContent ?? 0),
                    'uploadedAt' => $node->getElementsByTagName('LastModified')->item(0)?->textContent ?? now()->toIso8601String(),
                ];
            }
            $truncated = ($xml->getElementsByTagName('IsTruncated')->item(0)?->textContent ?? 'false') === 'true';
            $token = $truncated ? $xml->getElementsByTagName('NextContinuationToken')->item(0)?->textContent : null;
        } while ($token);
        usort($rows, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

        return $rows;
    }

    private function signer(): S3Signer
    {
        return new S3Signer((string) config('ak.r2.key'), (string) config('ak.r2.secret'), 'auto');
    }
}
