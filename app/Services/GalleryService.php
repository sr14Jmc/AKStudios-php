<?php

/**
 * Galerías privadas y selección de fotografías (SPEC cap. 16 a 18).
 *
 * - El estudio crea la galería desde una reserva o directamente para un
 *   cliente que contrató en persona (sin reserva), sube fotos de prueba (con
 *   marca de agua) y la abre para el cliente.
 * - El cliente entra con /galeria/<token> y su clave de 6 dígitos, marca sus
 *   fotos (el servidor confirma cada marca y el total real) y envía su
 *   selección definitiva, que queda bloqueada.
 * - Solo el estudio reabre una selección enviada, con motivo; la lista
 *   anterior queda en el historial de la reserva (si la galería tiene una).
 * - Al final sube las fotos finales (sin marca) y el enlace de entrega.
 *
 * Los archivos viven en storage/app/galleries/<galería>/ (carpeta privada:
 * solo se sirven por las rutas del panel o con la clave del cliente).
 *
 * Para no usar el hosting como almacén:
 * - Las fotos de prueba se borran del servidor PROOF_KEEP_DAYS (7) días
 *   después de que el cliente envía su selección, o de cerrar la galería
 *   (php artisan ak:galleries-cleanup, cada noche). La lista de elegidas
 *   (nombres) se conserva.
 * - O ni se suben: con un enlace externo (Drive, Pixieset…) el cliente ve
 *   ahí sus fotos y escribe en la web los números de sus elegidas.
 *
 * Traslado de `galleries.service.ts` (sharp → GD).
 */

namespace App\Services;

use App\Domain\Galleries;
use App\Exceptions\RequestRejected;
use App\Models\Gallery;
use App\Models\GalleryPhoto;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GalleryService
{
    /** Lado mayor de las fotos de prueba (livianas, para elegir) y de las finales. */
    public const PROOF_SIDE = 1800;

    public const FINAL_SIDE = 3200;

    /** Peso máximo de una foto subida. */
    public const MAX_UPLOAD_MB = 40;

    public function __construct(private RequestService $requests, private ClientService $clients) {}

    /** Carpeta privada de una galería. */
    public function dir(string $galleryId): string
    {
        return (config('ak.galleries_dir') ?: storage_path('app'.DIRECTORY_SEPARATOR.'galleries')).DIRECTORY_SEPARATOR.$galleryId;
    }

    /** Archivo de una foto. */
    public function path(GalleryPhoto $photo): string
    {
        return $this->dir($photo->gallery_id).DIRECTORY_SEPARATOR.$photo->id.'.webp';
    }

    // ───────────────────────── Panel ─────────────────────────

    /**
     * Galerías con su reserva, su cliente y sus cantidades (prueba, final,
     * elegidas). Se pueden filtrar por reserva o por cliente.
     *
     * @return Collection<int, Gallery>
     */
    public function list(?string $reservationId = null, ?string $clientId = null): Collection
    {
        $galleries = Gallery::query()->with(['reservation:id,code,client_name,client_phone', 'client:id,full_name,phone'])
            ->when($reservationId, fn ($q) => $q->where('reservation_id', $reservationId))
            ->when($clientId, fn ($q) => $q->where('client_id', $clientId))
            ->orderByDesc('updated_at')->get();
        $this->withCounts($galleries);

        return $galleries;
    }

    /** Agrega a cada galería `counts` = [prueba, final, picked] (pocas consultas). */
    public function withCounts(Collection $galleries): void
    {
        $ids = $galleries->pluck('id');
        $photos = GalleryPhoto::query()->whereIn('gallery_id', $ids)->selectRaw('gallery_id, kind, COUNT(*) AS n')->groupBy('gallery_id', 'kind')->get();
        $picks = DB::table('gallery_picks')->whereIn('gallery_id', $ids)->selectRaw('gallery_id, COUNT(*) AS n')->groupBy('gallery_id')->pluck('n', 'gallery_id');
        foreach ($galleries as $g) {
            $g->counts = [
                'prueba' => (int) ($photos->first(fn ($p) => $p->gallery_id === $g->id && $p->kind === 'prueba')?->n ?? 0),
                'final' => (int) ($photos->first(fn ($p) => $p->gallery_id === $g->id && $p->kind === 'final')?->n ?? 0),
                // Con enlace externo, las elegidas son las que escribió.
                'picked' => $g->isExternal() ? count($g->writtenSelection()) : (int) ($picks[$g->id] ?? 0),
            ];
        }
    }

    /**
     * Fotos de una galería con su marca de elegida.
     *
     * @param  list<string>  $kinds
     * @return Collection<int, GalleryPhoto>
     */
    public function photos(Gallery $gallery, array $kinds = ['prueba', 'final']): Collection
    {
        $picked = DB::table('gallery_picks')->where('gallery_id', $gallery->id)->pluck('photo_id')->flip();

        return GalleryPhoto::query()->where('gallery_id', $gallery->id)->whereIn('kind', $kinds)
            ->orderBy('kind')->orderBy('sort_order')->orderBy('created_at')->get()
            // Función con llaves: each() se detiene si la función devuelve false.
            ->each(function (GalleryPhoto $p) use ($picked): void {
                $p->picked = isset($picked[$p->id]);
            });
    }

    /** Crea la galería de una reserva (en borrador, con enlace y clave nuevos). */
    public function create(ReservationRequest $reservation, string $title, int $limit, User $user): Gallery
    {
        $gallery = $this->make($reservation->id, $reservation->client_id, $title, $limit, $user);
        $this->note($gallery, "Galería creada: {$title}", $user->id);

        return $gallery;
    }

    /**
     * Crea una galería sin reserva, para un cliente que contrató en persona
     * o por WhatsApp. Si su número ya está en Clientes se usa esa ficha; si
     * no, se crea una nueva.
     *
     * @param  array{fullName: string, phone: string}  $contact
     */
    public function createForClient(array $contact, string $title, int $limit, User $user): Gallery
    {
        $clientId = $this->clients->ensureForContact($contact);

        return $this->make(null, $clientId, $title, $limit, $user);
    }

    /** Guarda la galería nueva en borrador, con enlace secreto y clave de 6 dígitos. */
    private function make(?string $reservationId, ?string $clientId, string $title, int $limit, User $user): Gallery
    {
        return Gallery::query()->create([
            'reservation_id' => $reservationId,
            'client_id' => $clientId,
            'title' => $title,
            'selection_limit' => $limit,
            'instructions' => '',
            'delivery_url' => '',
            'token' => Str::random(32),
            'pin' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'created_by' => $user->id,
        ]);
    }

    /** Anota un hecho de la galería en el historial de su reserva (si tiene una). */
    private function note(Gallery $gallery, string $text, ?string $userId = null): void
    {
        $reservation = $gallery->reservation;
        if ($reservation) {
            $this->requests->recordEvent('reservation', $reservation->id, $reservation->status, $reservation->status, mb_substr($text, 0, 2000), $userId);
        }
    }

    /** Cambia título, límite, indicaciones, enlace externo de las fotos y enlace de entrega. */
    public function update(Gallery $gallery, array $input): void
    {
        $gallery->update([
            'title' => $input['title'],
            'selection_limit' => $input['selectionLimit'],
            'instructions' => $input['instructions'],
            'external_url' => $input['externalUrl'] ?? $gallery->external_url,
            'delivery_url' => $input['deliveryUrl'],
        ]);
    }

    /**
     * Cambia el estado. Reabrir una selección enviada exige motivo y deja la
     * lista anterior en el historial; abrir sin fotos de prueba o marcar
     * "lista" sin fotos finales ni enlace de entrega no se permite.
     *
     * @throws RequestRejected
     */
    public function changeStatus(Gallery $gallery, string $to, ?string $note, User $user): void
    {
        $from = $gallery->status;
        if (! Galleries::canChange($from, $to)) {
            throw new RequestRejected('INVALID_TRANSITION', 409, 'No se puede pasar de «'.Galleries::STATUS_LABELS[$from].'» a «'.(Galleries::STATUS_LABELS[$to] ?? $to).'».');
        }
        $reopening = Galleries::isReopening($from, $to);
        if ($reopening && ! $note) {
            throw new RequestRejected('VALIDATION_ERROR', 400, 'Escribe el motivo para reabrir la selección.', ['note' => 'Escribe el motivo']);
        }
        if ($reopening && $gallery->photos_purged_at && ! $gallery->isExternal()) {
            throw new RequestRejected('CONFLICT', 409, 'Las fotos de prueba ya se borraron del servidor ('.Galleries::PROOF_KEEP_DAYS.' días después de la selección). Para que vuelva a elegir, pega en Ajustes el enlace externo de las fotos o crea una galería nueva.');
        }
        $this->withCounts(collect([$gallery]));
        if ($to === 'abierta' && $gallery->counts['prueba'] === 0 && ! $gallery->isExternal()) {
            throw new RequestRejected('CONFLICT', 409, 'Sube al menos una foto de prueba (o pega en Ajustes el enlace externo de las fotos) antes de abrir la galería.');
        }
        if ($to === 'lista' && $gallery->counts['final'] === 0 && ! $gallery->delivery_url) {
            throw new RequestRejected('CONFLICT', 409, 'Sube las fotos finales o pega el enlace de entrega antes de marcarla como lista.');
        }

        $text = "Galería «{$gallery->title}»: ".Galleries::STATUS_LABELS[$from].' → '.Galleries::STATUS_LABELS[$to];
        if ($reopening) {
            $previous = $this->pickedNames($gallery);
            $text .= ". Motivo: {$note}. Selección anterior (".count($previous).'): '.implode(', ', $previous);
        } elseif ($note) {
            $text .= ". {$note}";
        }
        $gallery->update(['status' => $to] + ($reopening ? ['submitted_at' => null] : []));
        $this->note($gallery, $text, $user->id);
    }

    /**
     * Sube una foto: la gira según la cámara, la reduce, quita los datos
     * ocultos (EXIF/GPS) y la guarda como WebP. Las de prueba llevan marca de agua.
     *
     * @throws RequestRejected
     */
    public function addPhoto(Gallery $gallery, UploadedFile $file, string $kind): GalleryPhoto
    {
        if ($gallery->status === 'cerrada') {
            throw new RequestRejected('CONFLICT', 409, 'La galería está cerrada.');
        }
        if ($kind === 'prueba' && $gallery->photos_purged_at) {
            throw new RequestRejected('CONFLICT', 409, 'Las fotos de prueba de esta galería ya se borraron tras la selección. Para una nueva selección, crea otra galería.');
        }
        if ($file->getSize() > self::MAX_UPLOAD_MB * 1024 * 1024) {
            throw new RequestRejected('FILE_TOO_LARGE', 413, 'La foto pesa más de '.self::MAX_UPLOAD_MB.' MB.');
        }
        $proof = $kind === 'prueba';
        $result = MediaService::toWebp((string) file_get_contents($file->getRealPath()), $proof ? self::PROOF_SIDE : self::FINAL_SIDE, $proof ? 78 : 90, $proof);
        if ($proof) {
            $image = $result['image'];
            self::watermark($image);
            ob_start();
            imagewebp($image, null, 78);
            $result['data'] = (string) ob_get_clean();
        }

        $photo = GalleryPhoto::query()->create([
            'gallery_id' => $gallery->id,
            'kind' => $kind,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 200) ?: 'foto',
            'width' => $result['width'],
            'height' => $result['height'],
            'size_bytes' => strlen($result['data']),
            'sort_order' => (int) GalleryPhoto::query()->where('gallery_id', $gallery->id)->max('sort_order') + 1,
        ]);
        $dir = $this->dir($gallery->id);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (file_put_contents($this->path($photo), $result['data']) === false) {
            $photo->delete();
            throw new RequestRejected('STORAGE_ERROR', 500, 'No se pudo guardar la foto. Inténtalo de nuevo.');
        }
        $gallery->touch();

        return $photo;
    }

    /**
     * Quita una foto. Una foto elegida no se quita una vez enviada la selección.
     *
     * @throws RequestRejected
     */
    public function deletePhoto(Gallery $gallery, GalleryPhoto $photo): void
    {
        $picked = DB::table('gallery_picks')->where('gallery_id', $gallery->id)->where('photo_id', $photo->id)->exists();
        if ($picked && ! Galleries::clientCanPick($gallery->status) && $gallery->status !== 'borrador') {
            throw new RequestRejected('CONFLICT', 409, 'Esta foto está en la selección del cliente. Reabre la selección si necesitas quitarla.');
        }
        $path = $this->path($photo);
        $photo->delete();
        @unlink($path);
    }

    /**
     * Elimina una galería con sus fotos (no se puede si el cliente ya eligió).
     *
     * @throws RequestRejected
     */
    public function delete(Gallery $gallery): void
    {
        if ($gallery->submitted_at) {
            throw new RequestRejected('CONFLICT', 409, 'El cliente ya envió su selección: ciérrala en lugar de eliminarla.');
        }
        $dir = $this->dir($gallery->id);
        $gallery->delete();
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }

    /** Lista de elegidas en CSV para quien edita: número, archivo original y fecha. */
    public function selectionCsv(Gallery $gallery): string
    {
        if ($gallery->isExternal()) {
            $lines = ['N.°,Foto elegida (escrita por el cliente)'];
            foreach ($gallery->writtenSelection() as $i => $item) {
                $lines[] = ($i + 1).',"'.str_replace('"', '""', $item).'"';
            }

            return "\u{FEFF}".implode("\r\n", $lines)."\r\n";
        }
        $rows = DB::table('gallery_picks')->join('gallery_photos', 'gallery_photos.id', '=', 'gallery_picks.photo_id')
            ->where('gallery_picks.gallery_id', $gallery->id)->orderBy('gallery_photos.sort_order')
            ->get(['gallery_photos.original_name', 'gallery_picks.created_at']);
        $lines = ['N.°,Archivo,Elegida el'];
        foreach ($rows as $i => $r) {
            $lines[] = ($i + 1).',"'.str_replace('"', '""', $r->original_name).'",'.substr((string) $r->created_at, 0, 10);
        }

        return "\u{FEFF}".implode("\r\n", $lines)."\r\n";
    }

    // ───────────────────────── Cliente (enlace + clave) ─────────────────────────

    /**
     * Comprueba la clave. Responde igual si el enlace no existe o la clave
     * falla (no revela nada).
     *
     * @throws RequestRejected
     */
    public function checkPin(?Gallery $gallery, string $pin): Gallery
    {
        if (! $gallery || ! hash_equals($gallery->pin, str_pad(trim($pin), 6, ' '))) {
            throw new RequestRejected('UNAUTHORIZED', 401, 'La clave no es correcta.');
        }
        if (! Galleries::clientCanView($gallery->status)) {
            throw new RequestRejected('FORBIDDEN', 403, 'Esta galería no está disponible en este momento.');
        }

        return $gallery;
    }

    /**
     * Marca o desmarca una foto. Devuelve el resultado real y el total
     * confirmado (SPEC cap. 16.4: el color en pantalla no basta).
     *
     * @return array{photoId: string, picked: bool, count: int}
     *
     * @throws RequestRejected
     */
    public function pick(Gallery $gallery, string $photoId, bool $picked): array
    {
        if (! Galleries::clientCanPick($gallery->status)) {
            throw new RequestRejected('CONFLICT', 409, 'Tu selección ya fue enviada. Si necesitas cambiarla, escríbenos.');
        }
        $exists = GalleryPhoto::query()->whereKey($photoId)->where('gallery_id', $gallery->id)->where('kind', 'prueba')->exists();
        if (! $exists) {
            throw new RequestRejected('NOT_FOUND', 404, 'La foto ya no está en la galería.');
        }
        $picks = DB::table('gallery_picks')->where('gallery_id', $gallery->id);
        if ($picked) {
            if (! Galleries::canPickMore((clone $picks)->count(), $gallery->selection_limit)
                && ! (clone $picks)->where('photo_id', $photoId)->exists()) {
                throw new RequestRejected('CONFLICT', 409, "Ya elegiste las {$gallery->selection_limit} fotos de tu paquete. Quita una para elegir otra.");
            }
            DB::table('gallery_picks')->insertOrIgnore(['gallery_id' => $gallery->id, 'photo_id' => $photoId, 'created_at' => now()]);
        } else {
            (clone $picks)->where('photo_id', $photoId)->delete();
        }

        return ['photoId' => $photoId, 'picked' => $picked, 'count' => (clone $picks)->count()];
    }

    /**
     * Envía la selección definitiva: queda bloqueada y el estudio recibe el
     * aviso en el historial de la reserva.
     *
     * @throws RequestRejected
     */
    public function submit(Gallery $gallery): void
    {
        if (! Galleries::clientCanPick($gallery->status)) {
            throw new RequestRejected('CONFLICT', 409, 'Tu selección ya fue enviada.');
        }
        $count = DB::table('gallery_picks')->where('gallery_id', $gallery->id)->count();
        if ($problem = Galleries::selectionError($count, $gallery->selection_limit)) {
            throw new RequestRejected('CONFLICT', 409, $problem);
        }
        $updated = Gallery::query()->whereKey($gallery->id)->where('status', 'abierta')->update(['status' => 'enviada', 'submitted_at' => now(), 'updated_at' => now()]);
        if ($updated === 0) {
            throw new RequestRejected('CONFLICT', 409, 'Tu selección ya fue enviada.');
        }
        $this->note($gallery, "El cliente envió su selección de «{$gallery->title}»: {$count} fotos.");
    }

    /**
     * Galería con enlace externo: guarda la lista que escribió el cliente
     * (borrador) o la envía como selección definitiva. Devuelve cuántas fotos
     * tiene la lista.
     *
     * @throws RequestRejected
     */
    public function saveSelectionText(Gallery $gallery, string $text, bool $submit): int
    {
        if (! $gallery->isExternal()) {
            throw new RequestRejected('CONFLICT', 409, 'En esta galería eliges tocando el corazón de cada foto.');
        }
        if (! Galleries::clientCanPick($gallery->status)) {
            throw new RequestRejected('CONFLICT', 409, 'Tu selección ya fue enviada. Si necesitas cambiarla, escríbenos.');
        }
        $text = mb_substr(trim($text), 0, 5000);
        $items = Galleries::parseSelection($text);
        if (! $submit) {
            $gallery->update(['selection_text' => $text]);

            return count($items);
        }
        if ($problem = Galleries::selectionError(count($items), $gallery->selection_limit)) {
            throw new RequestRejected('CONFLICT', 409, $problem, ['selection' => $problem]);
        }
        $updated = Gallery::query()->whereKey($gallery->id)->where('status', 'abierta')
            ->update(['selection_text' => $text, 'status' => 'enviada', 'submitted_at' => now(), 'updated_at' => now()]);
        if ($updated === 0) {
            throw new RequestRejected('CONFLICT', 409, 'Tu selección ya fue enviada.');
        }
        $this->note($gallery, "El cliente envió su selección de «{$gallery->title}»: ".count($items).' fotos: '.implode(', ', $items));

        return count($items);
    }

    /**
     * Borra del servidor los archivos de las fotos de prueba (la lista de
     * elegidas se conserva: los nombres quedan en la base). Queda anotado.
     */
    public function purgeProofs(Gallery $gallery): int
    {
        $proofs = GalleryPhoto::query()->where('gallery_id', $gallery->id)->where('kind', 'prueba')->get();
        foreach ($proofs as $photo) {
            @unlink($this->path($photo));
        }
        $gallery->update(['photos_purged_at' => now()]);
        $this->note($gallery, "Se borraron del servidor las {$proofs->count()} fotos de prueba de «{$gallery->title}» (".Galleries::PROOF_KEEP_DAYS.' días después de la selección). La lista de elegidas se conserva.');

        return $proofs->count();
    }

    /**
     * Limpieza nocturna (ak:galleries-cleanup): borra las fotos de prueba de
     * las galerías cuya selección se envió hace PROOF_KEEP_DAYS días o más, o
     * que se cerraron hace ese tiempo.
     *
     * @return array{galleries: int, photos: int}
     */
    public function cleanup(): array
    {
        $limit = now()->subDays(Galleries::PROOF_KEEP_DAYS);
        $due = Gallery::query()->whereNull('photos_purged_at')
            ->whereExists(fn ($q) => $q->from('gallery_photos')->whereColumn('gallery_photos.gallery_id', 'galleries.id')->where('kind', 'prueba'))
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereNotNull('submitted_at')->where('submitted_at', '<=', $limit)->where('status', '!=', 'abierta'))
                ->orWhere(fn ($q) => $q->where('status', 'cerrada')->where('updated_at', '<=', $limit)))
            ->get();
        $photos = 0;
        foreach ($due as $gallery) {
            $photos += $this->purgeProofs($gallery);
        }

        return ['galleries' => $due->count(), 'photos' => $photos];
    }

    /** Nombres de los archivos elegidos (o lo que escribió el cliente), en orden. */
    public function pickedNames(Gallery $gallery): array
    {
        if ($gallery->isExternal()) {
            return $gallery->writtenSelection();
        }

        return DB::table('gallery_picks')->join('gallery_photos', 'gallery_photos.id', '=', 'gallery_picks.photo_id')
            ->where('gallery_picks.gallery_id', $gallery->id)->orderBy('gallery_photos.sort_order')->pluck('gallery_photos.original_name')->all();
    }

    /**
     * Marca de agua en diagonal, repetida ("AK JhamilMc Studios · prueba"),
     * blanca semitransparente con un borde oscuro tenue para que se lea en
     * fotos claras y oscuras.
     */
    public static function watermark(\GdImage $image): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $font = resource_path('pdf/fonts/playfair-display-latin-400-normal.ttf');
        $px = max(12, (int) round(max($w, $h) / 22));
        $size = $px * 0.75; // GD mide la letra en puntos
        $text = 'AK JhamilMc Studios · prueba';
        $box = imagettfbbox($size, 0, $font, $text);
        $textWidth = abs($box[2] - $box[0]);
        $step = $textWidth + $px * 2;
        $angle = 24;
        $rad = deg2rad($angle);
        [$cx, $cy] = [$w / 2, $h / 2];
        $white = imagecolorallocatealpha($image, 255, 255, 255, 99);
        $shadow = imagecolorallocatealpha($image, 0, 0, 0, 112);
        imagealphablending($image, true);
        $span = (int) ceil(hypot($w, $h));
        // Rejilla en el espacio girado, llevada a la foto alrededor del centro.
        for ($row = -$span; $row <= $span; $row += $px * 4) {
            $shift = (int) (($row / ($px * 4)) % 2) * $step / 2;
            for ($col = -$span; $col <= $span; $col += $step) {
                $x0 = $col + $shift;
                $y0 = $row;
                $x = $cx + $x0 * cos($rad) + $y0 * sin($rad);
                $y = $cy - $x0 * sin($rad) + $y0 * cos($rad);
                if ($x < -$step || $x > $w + $step || $y < -$step || $y > $h + $step) {
                    continue;
                }
                foreach ([[1, 1], [-1, -1]] as [$dx, $dy]) {
                    imagettftext($image, $size, $angle, (int) $x + $dx, (int) $y + $dy, $shadow, $font, $text);
                }
                imagettftext($image, $size, $angle, (int) $x, (int) $y, $white, $font, $text);
            }
        }
    }
}
