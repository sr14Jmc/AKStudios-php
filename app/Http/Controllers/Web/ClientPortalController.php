<?php

/**
 * Mi Espacio AK (/mi-espacio-ak): el cliente entra con el código de su
 * reserva y su WhatsApp (completo o últimos 4 dígitos) y ve su reserva,
 * pagos, galerías, la entrega de videos y archivos (descarga directa desde
 * Cloudflare R2) y el mensaje del estudio. El acceso dura 24 horas en ese
 * navegador. No aparece en buscadores. Traslado del portal de la Suite V4.8.
 */

namespace App\Http\Controllers\Web;

use App\Domain\ClientPortal;
use App\Domain\Galleries;
use App\Exceptions\RequestRejected;
use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\ReservationRequest;
use App\Services\ClientPortalService;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientPortalController extends Controller
{
    public function __construct(private ClientPortalService $portal) {}

    /** Pantalla de acceso o, si ya entró, su espacio. */
    public function show(Request $request): View
    {
        $reservation = $this->current($request);

        return $reservation
            ? view('web.portal.show', $this->portal->dashboard($reservation))
            : view('web.portal.login');
    }

    /** Comprueba código + WhatsApp y abre el espacio en este navegador. */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:24'],
        ], ['code.*' => 'Escribe el código de tu reserva', 'phone.*' => 'Escribe tu WhatsApp o sus últimos 4 dígitos']);
        try {
            $reservation = $this->portal->find($data['code'], $data['phone'], (string) $request->ip());
        } catch (RequestRejected $e) {
            return back()->withInput($request->only('code'))->with('error', $e->getMessage());
        }
        $request->session()->regenerate();
        $request->session()->put('portal', ['reservation' => $reservation->id, 'until' => now()->addHours(ClientPortal::SESSION_HOURS)->timestamp]);

        return redirect()->route('portal');
    }

    /** Cierra el espacio en este navegador. */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget('portal');

        return redirect()->route('portal')->with('success', 'Cerraste tu espacio en este equipo.');
    }

    /** Abre una galería suya sin pedir otra clave (ya entró con su reserva). */
    public function gallery(Request $request, Gallery $gallery): RedirectResponse
    {
        $reservation = $this->current($request);
        abort_unless($reservation && $this->portal->visibleGalleries($reservation)->contains('id', $gallery->id), 404);
        abort_unless(Galleries::clientCanView($gallery->status), 404);
        $request->session()->put('gallery.'.$gallery->token, $gallery->id);

        return redirect()->route('gallery', $gallery->token);
    }

    /**
     * Descarga de un archivo de su entrega: enlace temporal de Cloudflare R2
     * (el archivo baja directo de R2, no pasa por la web). Solo archivos de la
     * carpeta de su reserva y con la entrega publicada.
     */
    public function download(Request $request, DeliveryService $deliveries): RedirectResponse
    {
        $reservation = $this->current($request);
        if (! $reservation) {
            return redirect()->route('portal')->with('error', 'Tu acceso venció. Vuelve a entrar con tu código y WhatsApp.');
        }
        abort_unless($reservation->delivery_published_at, 404);
        $url = $deliveries->downloadUrl($reservation, (string) $request->query('archivo', ''), 'cliente');
        if (! $url) {
            return redirect()->to(route('portal').'#entrega')->with('error', 'Ese archivo ya no está disponible. Escríbenos si necesitas otra copia.');
        }

        return redirect()->away($url);
    }

    /** Reserva abierta en este navegador (si el acceso no venció). */
    private function current(Request $request): ?ReservationRequest
    {
        $portal = $request->session()->get('portal');
        if (! is_array($portal) || ($portal['until'] ?? 0) < now()->timestamp) {
            $request->session()->forget('portal');

            return null;
        }

        return ReservationRequest::query()->find($portal['reservation'] ?? null);
    }
}
