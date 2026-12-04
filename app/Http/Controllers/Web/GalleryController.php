<?php

/**
 * Galería privada del cliente (/galeria/<token>): pide la clave de 6
 * números la primera vez (queda recordada en la sesión del navegador);
 * luego muestra sus fotos para elegir o, si está lista, la entrega.
 * 10 claves equivocadas en 15 minutos bloquean el acceso un rato.
 * No aparece en buscadores.
 */

namespace App\Http\Controllers\Web;

use App\Domain\Galleries;
use App\Exceptions\RequestRejected;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Panel\GalleryController as PanelGalleryController;
use App\Models\Gallery;
use App\Models\GalleryPhoto;
use App\Services\GalleryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GalleryController extends Controller
{
    private const MAX_FAILS = 10;

    private const WINDOW_SECONDS = 900;

    public function __construct(private GalleryService $galleries) {}

    /** Pantalla de la galería (o de la clave, o "no disponible"). */
    public function show(Request $request, string $token): View
    {
        $gallery = Gallery::query()->where('token', $token)->first();
        if (! $gallery || ! $this->unlocked($request, $gallery)) {
            return view('web.gallery.pin', ['token' => $token]);
        }
        $this->galleries->expireIfOverdue($gallery);
        if (! Galleries::clientCanView($gallery->status)) {
            return view('web.gallery.unavailable', ['expired' => $gallery->expired_at !== null]);
        }
        $kinds = $gallery->status === 'lista' ? ['prueba', 'final'] : ['prueba'];

        return view('web.gallery.show', [
            'g' => $gallery,
            'token' => $token,
            'firstName' => $gallery->clientFirstName(),
            'photos' => $this->galleries->photos($gallery, $kinds),
        ]);
    }

    /** Comprueba la clave y abre la galería en este navegador. */
    public function unlock(Request $request, string $token): RedirectResponse
    {
        $key = 'gallery-pin:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_FAILS)) {
            return back()->with('error', 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.');
        }
        $gallery = Gallery::query()->where('token', $token)->first();
        try {
            $this->galleries->checkPin($gallery, (string) $request->input('pin', ''));
        } catch (RequestRejected $e) {
            if ($e->errorCode === 'UNAUTHORIZED') {
                RateLimiter::hit($key, self::WINDOW_SECONDS);
            }

            return back()->with('error', $e->getMessage());
        }
        $request->session()->put('gallery.'.$token, $gallery->id);

        return redirect()->route('gallery', $token);
    }

    /** Foto para el cliente (las finales solo con la galería lista). */
    public function photo(Request $request, string $token, string $photoId): BinaryFileResponse
    {
        // Una imagen no puede "volver atrás": sin clave responde el código tal cual.
        try {
            $gallery = $this->open($request, $token);
        } catch (RequestRejected $e) {
            abort($e->status);
        }
        $photo = GalleryPhoto::query()->whereKey($photoId)->where('gallery_id', $gallery->id)->first();
        abort_if(! $photo || ($photo->kind === 'final' && $gallery->status !== 'lista'), 404);

        return PanelGalleryController::photoResponse($this->galleries->path($photo), $photo->original_name, $request->boolean('descargar'));
    }

    /** Marca o desmarca una foto (JSON con el total confirmado). */
    public function pick(Request $request, string $token): JsonResponse
    {
        $data = $request->validate(['photoId' => ['required', 'string', 'max:64'], 'picked' => ['required', 'boolean']]);

        return response()->json($this->galleries->pick($this->open($request, $token), $data['photoId'], (bool) $data['picked']));
    }

    /** Envía la selección definitiva. */
    public function submit(Request $request, string $token): RedirectResponse
    {
        $this->galleries->submit($this->open($request, $token));

        return redirect()->route('gallery', $token)->with('success', '¡Recibimos tu selección! Te avisaremos por WhatsApp cuando esté lista.');
    }

    /**
     * Galería con enlace externo: guarda la lista de fotos que escribió el
     * cliente ("guardar") o la envía como selección definitiva ("enviar").
     */
    public function selection(Request $request, string $token): RedirectResponse
    {
        $data = $request->validate([
            'selection' => ['nullable', 'string', 'max:5000'],
            'action' => ['required', 'in:guardar,enviar'],
        ], ['selection.max' => 'La lista es demasiado larga']);
        $submit = $data['action'] === 'enviar';
        $count = $this->galleries->saveSelectionText($this->open($request, $token), (string) ($data['selection'] ?? ''), $submit);

        return redirect()->route('gallery', $token)->with('success', $submit
            ? '¡Recibimos tu selección! Te avisaremos por WhatsApp cuando esté lista.'
            : 'Guardamos tu lista ('.($count === 1 ? '1 foto' : "{$count} fotos").'). Puedes seguir editándola y enviarla cuando termines.');
    }

    /** true si este navegador ya escribió la clave correcta. */
    private function unlocked(Request $request, Gallery $gallery): bool
    {
        return $request->session()->get('gallery.'.$gallery->token) === $gallery->id;
    }

    /**
     * Galería abierta en este navegador y visible para el cliente.
     *
     * @throws RequestRejected
     */
    private function open(Request $request, string $token): Gallery
    {
        $gallery = Gallery::query()->where('token', $token)->first();
        if (! $gallery || ! $this->unlocked($request, $gallery)) {
            throw new RequestRejected('UNAUTHORIZED', 401, 'Vuelve a escribir la clave de tu galería.');
        }
        if (! Galleries::clientCanView($gallery->status)) {
            throw new RequestRejected('FORBIDDEN', 403, 'Esta galería no está disponible en este momento.');
        }

        return $gallery;
    }
}
