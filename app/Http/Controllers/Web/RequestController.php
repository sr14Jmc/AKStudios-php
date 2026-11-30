<?php

/**
 * Formularios de la web pública:
 * - /cotizar: cotizador (catálogo, extras y total estimado en vivo);
 * - /reservar-sesion: calendario de disponibilidad, solicitud de reserva y
 *   "Consulta tu reserva".
 *
 * Las páginas se dibujan en el servidor; los envíos y el cambio de mes del
 * calendario van por JSON (Alpine.js, resources/js/requests.js).
 */

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\QuoteRequestForm;
use App\Http\Requests\Web\ReservationLookupForm;
use App\Http\Requests\Web\ReservationRequestForm;
use App\Services\AvailabilityService;
use App\Services\ClientPortalService;
use App\Services\QuoteService;
use App\Services\ReservationService;
use App\Services\WebContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RequestController extends Controller
{
    public function __construct(
        private WebContentService $content,
        private AvailabilityService $availability,
    ) {}

    /** /cotizar — acepta ?paquete=… y ?categoria=… para preseleccionar. */
    public function quote(Request $request): View
    {
        $texts = $this->content->page('cotizar');

        return view('web.pages.quote', [
            'texts' => $texts,
            'title' => 'Cotizar',
            'description' => $texts['seo'],
            'initialPackageId' => (string) $request->query('paquete', ''),
            'initialCategoryId' => (string) $request->query('categoria', ''),
            // La primera fecha posible sale de la anticipación mínima del panel.
            'minDate' => $this->availability->minDate(),
        ]);
    }

    /** POST /cotizar — registra la solicitud y devuelve su código. */
    public function storeQuote(QuoteRequestForm $form, QuoteService $quotes): JsonResponse
    {
        $result = $quotes->createPublic($form->validated());

        return response()->json(['status' => 'saved'] + $result, $result['duplicate'] ? 200 : 201);
    }

    /** /reservar-sesion — acepta ?servicio=… para preseleccionar. Abre en el mes actual. */
    public function booking(Request $request): View
    {
        $texts = $this->content->page('reservar');

        return view('web.pages.booking', [
            'texts' => $texts,
            'title' => 'Reservar sesión',
            'description' => $texts['seo'],
            'initialServiceId' => (string) $request->query('servicio', ''),
            'month' => $this->availability->publicMonth(),
        ]);
    }

    /** GET /reservar-sesion/disponibilidad?mes=2026-12 — calendario de otro mes. */
    public function month(Request $request): JsonResponse
    {
        $month = (string) $request->query('mes', '');
        if (! $this->availability->isOpenMonth($month)) {
            return response()->json(['status' => 'invalid', 'message' => 'Ese mes no está disponible.'], 422);
        }

        return response()->json($this->availability->publicMonth($month));
    }

    /** POST /reservar-sesion — registra la solicitud y devuelve su código. */
    public function storeReservation(ReservationRequestForm $form, ReservationService $reservations): JsonResponse
    {
        $result = $reservations->createPublic($form->validated());

        return response()->json(['status' => 'saved'] + $result, $result['duplicate'] ? 200 : 201);
    }

    /** POST /reservar-sesion/consulta — estado de una reserva (código + WhatsApp completo o últimos 4 dígitos). */
    public function lookup(ReservationLookupForm $form, ReservationService $reservations, ClientPortalService $portal): JsonResponse
    {
        $data = $form->validated();
        $reservation = $portal->find($data['code'], $data['phone'], (string) $form->ip());

        return response()->json(['status' => 'found', 'reservation' => $reservations->publicStatus($reservation)]);
    }
}
