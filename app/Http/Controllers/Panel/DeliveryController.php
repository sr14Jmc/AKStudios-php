<?php

/**
 * Entrega de videos y archivos grandes (Cloudflare R2) desde la ficha de la
 * reserva: actualizar la lista de la carpeta, publicar u ocultar en Mi
 * Espacio AK y probar una descarga. Las reglas están en DeliveryService.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\ReservationRequest;
use App\Services\DeliveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function __construct(private DeliveryService $deliveries) {}

    /** Vuelve a leer la carpeta en R2 (tras subir archivos nuevos). */
    public function refresh(ReservationRequest $reservation): RedirectResponse
    {
        $count = count($this->deliveries->files($reservation, fresh: true));

        return $this->back($reservation)->with('success', $count === 1 ? 'Lista actualizada: 1 archivo.' : "Lista actualizada: {$count} archivos.");
    }

    /** Publica u oculta la entrega en Mi Espacio AK. */
    public function publish(Request $request, ReservationRequest $reservation): RedirectResponse
    {
        $on = $request->boolean('publish');
        if ($on && $this->deliveries->files($reservation, fresh: true) === []) {
            return $this->back($reservation)->with('error', 'La carpeta '.DeliveryService::folder($reservation).' está vacía en R2: sube los archivos antes de publicar.');
        }
        $this->deliveries->publish($reservation, $on, $request->user());

        return $this->back($reservation)->with('success', $on ? 'Entrega publicada: el cliente ya la ve en Mi Espacio AK.' : 'Entrega oculta: el cliente ya no la ve.');
    }

    /** Descarga de prueba para el equipo (enlace temporal de R2). */
    public function download(Request $request, ReservationRequest $reservation): RedirectResponse
    {
        $url = $this->deliveries->downloadUrl($reservation, (string) $request->query('archivo', ''), 'equipo');
        abort_unless($url, 404);

        return redirect()->away($url);
    }

    private function back(ReservationRequest $reservation): RedirectResponse
    {
        return redirect()->to(route('panel.reservations.show', $reservation).'#entrega');
    }
}
