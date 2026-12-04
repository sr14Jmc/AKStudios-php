<?php

/**
 * Galerías privadas en el panel (SPEC cap. 36.8): lista, nueva galería sin
 * reserva (cliente que contrató en persona), detalle con
 * subida de fotos, estado, ajustes, enlace y clave para el cliente, lista de
 * elegidas en CSV, y fotos servidas solo al equipo.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\NewGalleryForm;
use App\Models\Client;
use App\Models\Gallery;
use App\Models\GalleryPhoto;
use App\Models\ReservationRequest;
use App\Services\GalleryService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GalleryController extends Controller
{
    public function __construct(private GalleryService $galleries) {}

    /** Todas las galerías, las más recientes primero. */
    public function index(): View
    {
        $this->galleries->expireOverdue(); // las vencidas se ven ya como cerradas

        return view('panel.galleries.index', ['galleries' => $this->galleries->list()]);
    }

    /** Detalle de una galería. */
    public function show(Gallery $gallery): View
    {
        $this->galleries->expireIfOverdue($gallery);
        $gallery->load(['reservation:id,code,client_name,client_phone', 'client:id,full_name,phone']);
        $this->galleries->withCounts(collect([$gallery]));

        return view('panel.galleries.show', [
            'g' => $gallery,
            'photos' => $this->galleries->photos($gallery),
            'webUrl' => rtrim((string) config('app.url'), '/'),
        ]);
    }

    /**
     * Formulario de nueva galería sin reserva. Con ?cliente=<id> (desde la
     * ficha del cliente) llega con su nombre y WhatsApp ya escritos.
     */
    public function create(Request $request): View
    {
        $client = $request->filled('cliente') ? Client::query()->find($request->string('cliente')->toString()) : null;

        return view('panel.galleries.create', ['client' => $client]);
    }

    /** Crea la galería para un cliente sin reserva y la abre. */
    public function storeForClient(NewGalleryForm $request): RedirectResponse
    {
        $data = $request->payload();
        $gallery = $this->galleries->createForClient($data['contact'], $data['title'], $data['selectionLimit'], $request->user());

        return redirect()->route('panel.galleries.show', $gallery)->with('success', 'Galería creada. Sube las fotos de prueba y ábrela para el cliente.');
    }

    /** Crea la galería de una reserva y la abre. */
    public function store(Request $request, ReservationRequest $reservation): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'selectionLimit' => ['required', 'integer', 'min:0', 'max:2000'],
        ], ['title.*' => 'Escribe un título', 'selectionLimit.*' => 'Un número de 0 a 2000']);
        $gallery = $this->galleries->create($reservation, trim($data['title']), (int) $data['selectionLimit'], $request->user());

        return redirect()->route('panel.galleries.show', $gallery)->with('success', 'Galería creada. Sube las fotos de prueba y ábrela para el cliente.');
    }

    /** Guarda título, límite, indicaciones y enlace de entrega. */
    public function update(Request $request, Gallery $gallery): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'selectionLimit' => ['required', 'integer', 'min:0', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'externalUrl' => ['nullable', 'url:http,https', 'max:500'],
            'deliveryUrl' => ['nullable', 'url', 'max:500'],
        ], [
            'title.*' => 'Escribe un título', 'selectionLimit.*' => 'Un número de 0 a 2000',
            'instructions.max' => 'Máximo 500 caracteres', 'deliveryUrl.*' => 'Pega el enlace completo (https://…)',
            'externalUrl.*' => 'Pega el enlace completo del álbum (https://…)',
        ]);
        $this->galleries->update($gallery, [
            'title' => trim($data['title']),
            'selectionLimit' => (int) $data['selectionLimit'],
            'instructions' => trim((string) ($data['instructions'] ?? '')),
            'externalUrl' => trim((string) ($data['externalUrl'] ?? '')),
            'deliveryUrl' => trim((string) ($data['deliveryUrl'] ?? '')),
        ]);

        return back()->with('success', 'Guardado.');
    }

    /** Cambia el estado (reabrir pide motivo). */
    public function status(Request $request, Gallery $gallery): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['borrador', 'abierta', 'en_edicion', 'lista', 'cerrada'])],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $this->galleries->changeStatus($gallery, $data['status'], ($data['note'] ?? null) ?: null, $request->user());

        return back()->with('success', 'Estado actualizado.');
    }

    /** Da 3 días más para elegir (galería abierta o cerrada por plazo vencido). */
    public function extend(Request $request, Gallery $gallery): RedirectResponse
    {
        $this->galleries->extend($gallery, $request->user());

        return back()->with('success', 'Listo: el cliente tiene '.\App\Domain\Galleries::SELECTION_DAYS.' días más para elegir.');
    }

    /** Sube una foto (JSON, una por pedido para mostrar el avance). */
    public function upload(Request $request, Gallery $gallery): JsonResponse
    {
        $request->validate(
            ['file' => ['required', 'file', 'max:'.(GalleryService::MAX_UPLOAD_MB * 1024)], 'kind' => ['required', 'in:prueba,final']],
            ['file.max' => 'La foto pesa más de '.GalleryService::MAX_UPLOAD_MB.' MB.', 'file.*' => 'No se pudo recibir la foto.'],
        );
        $photo = $this->galleries->addPhoto($gallery, $request->file('file'), $request->input('kind'));

        return response()->json(['id' => $photo->id, 'kind' => $photo->kind], 201);
    }

    /** Quita una foto. */
    public function deletePhoto(Gallery $gallery, GalleryPhoto $photo): RedirectResponse
    {
        abort_unless($photo->gallery_id === $gallery->id, 404);
        $this->galleries->deletePhoto($gallery, $photo);

        return back()->with('success', 'Foto quitada.');
    }

    /** Elimina la galería con todas sus fotos (la lista de elegidas queda en el historial). */
    public function destroy(Request $request, Gallery $gallery): RedirectResponse
    {
        $reservationId = $gallery->reservation_id;
        $this->galleries->delete($gallery, $request->user());
        $back = $reservationId ? route('panel.reservations.show', $reservationId) : route('panel.galleries');

        return redirect($back)->with('success', 'Galería eliminada.');
    }

    /** Foto para el equipo (?descargar=1 la baja como archivo). */
    public function photo(Request $request, Gallery $gallery, GalleryPhoto $photo): BinaryFileResponse
    {
        abort_unless($photo->gallery_id === $gallery->id, 404);

        return self::photoResponse($this->galleries->path($photo), $photo->original_name, $request->boolean('descargar'));
    }

    /** Lista de elegidas en CSV. */
    public function csv(Gallery $gallery): Response
    {
        $name = 'seleccion-'.(PdfService::fileSafe($gallery->title, 6) ?: 'galeria').'.csv';

        return response($this->galleries->selectionCsv($gallery), 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$name}\"",
        ]);
    }

    /** Respuesta de una foto privada: nunca la guardan cachés compartidas. */
    public static function photoResponse(string $path, string $name, bool $download): BinaryFileResponse
    {
        abort_unless(is_file($path), 404);
        $base = substr(preg_replace('/[^\w.-]+/', '_', pathinfo($name, PATHINFO_FILENAME)), 0, 80) ?: 'foto';
        $response = response()->file($path, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, max-age=3600']);
        if ($download) {
            $response->setContentDisposition('attachment', "{$base}.webp");
        }

        return $response;
    }
}
