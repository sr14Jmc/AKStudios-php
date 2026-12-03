<?php

/**
 * Reservas en el panel: lista con filtro por estado, contratación directa
 * (sin cotización), detalle con precio
 * acordado, pagos, cambio de estado e historial. Confirmar una reserva es
 * una decisión del equipo.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\CalendarDate;
use App\Domain\Money;
use App\Domain\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\DirectReservationForm;
use App\Http\Requests\Panel\PaymentForm;
use App\Http\Requests\Panel\PricingForm;
use App\Models\Category;
use App\Models\Client;
use App\Models\Package;
use App\Models\PaymentMovement;
use App\Models\ReservationRequest;
use App\Services\DeliveryService;
use App\Services\PaymentService;
use App\Services\RequestService;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    /** Lista (las 200 más recientes), filtrable con ?estado=. */
    public function index(Request $request): View
    {
        $status = $request->query('estado');
        $status = array_key_exists((string) $status, RequestStatus::RESERVATION_LABELS) ? $status : null;

        return view('panel.reservations.index', [
            'status' => $status,
            'reservations' => ReservationRequest::query()->when($status, fn ($q) => $q->where('status', $status))->latest()->limit(200)->get(),
        ]);
    }

    /**
     * Contratación directa: cliente, servicio, fecha, precio y adelanto en un
     * solo paso. Acepta ?cliente=<id> para empezar con ese cliente.
     */
    public function create(Request $request): View
    {
        $client = $request->query('cliente') ? Client::query()->find($request->query('cliente')) : null;

        return view('panel.reservations.create', [
            'client' => $client,
            'categories' => Category::query()->orderByDesc('active')->orderBy('sort_order')->get(['id', 'name', 'active']),
            // Primero los publicados; también se pueden registrar los ocultos en la web.
            'packages' => Package::query()->orderByDesc('active')->orderBy('sort_order')->get(['id', 'category_id', 'name', 'price_cents', 'active']),
            'today' => CalendarDate::today(now()),
            'idempotencyKey' => old('idempotencyKey', (string) Str::uuid()),
        ]);
    }

    /** Registra la contratación y abre la reserva creada. */
    public function store(DirectReservationForm $form, ReservationService $reservations): RedirectResponse
    {
        $reservation = $reservations->createDirect($form->payload(), $form->user());

        return redirect()->route('panel.reservations.show', $reservation)->with('success', 'Contratación registrada.');
    }

    /** Detalle de una reserva. */
    public function show(ReservationRequest $reservation, RequestService $requests, DeliveryService $deliveries): View
    {
        $payments = $this->payments->summary($reservation);
        // Sugerencia de importe: lo que falta del adelanto o, si ya se cubrió, el saldo.
        $pendingDeposit = $payments['depositCents'] !== null ? max($payments['depositCents'] - $payments['netCents'], 0) : 0;
        $suggested = $pendingDeposit > 0 ? $pendingDeposit : max($payments['balanceCents'] ?? 0, 0);

        return view('panel.reservations.show', [
            'r' => $reservation,
            'payments' => $payments,
            'suggested' => $suggested > 0 ? Money::toInput($suggested) : '',
            'today' => CalendarDate::today(now()),
            'paymentKey' => (string) Str::uuid(),
            'events' => $requests->events('reservation', $reservation->id),
            'delivery' => $deliveries->forPanel($reservation),
        ]);
    }

    /** Cambia el estado (con nota opcional para el historial). */
    public function status(Request $request, ReservationRequest $reservation, ReservationService $reservations): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(RequestStatus::RESERVATION_LABELS))],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $reservations->changeStatus($reservation, $data['status'], $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Estado actualizado.');
    }

    /** Guarda el precio acordado. */
    public function pricing(PricingForm $form, ReservationRequest $reservation): RedirectResponse
    {
        $this->payments->setPricing($reservation, $form->payload(), $form->user());

        return back()->with('success', 'Precio guardado.');
    }

    /** Guarda el mensaje que el cliente ve en Mi Espacio AK (vacío = el texto de bienvenida). */
    public function clientMessage(Request $request, ReservationRequest $reservation): RedirectResponse
    {
        $data = $request->validate(['clientMessage' => ['nullable', 'string', 'max:500']], ['clientMessage.max' => 'Máximo 500 caracteres']);
        $reservation->update(['client_message' => trim((string) ($data['clientMessage'] ?? '')) ?: null]);

        return redirect()->to(route('panel.reservations.show', $reservation).'#mi-espacio')->with('success', 'Mensaje para el cliente guardado.');
    }

    /** Registra un pago o reembolso. */
    public function storePayment(PaymentForm $form, ReservationRequest $reservation): RedirectResponse
    {
        $this->payments->create($reservation, $form->payload(), $form->user());

        return redirect()->to(route('panel.reservations.show', $reservation).'#pagos')->with('success', 'Movimiento registrado.');
    }

    /** Anula un movimiento con su motivo (no se borra). */
    public function voidPayment(Request $request, PaymentMovement $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:300']], ['reason.*' => 'Escribe el motivo de la anulación']);
        $this->payments->void($payment, trim($data['reason']), $request->user());

        return redirect()->to(route('panel.reservations.show', $payment->reservation_id).'#pagos')->with('success', 'Movimiento anulado.');
    }
}
