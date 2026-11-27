<?php

/**
 * Cotizaciones en el panel: lista con filtro por estado, nueva cotización
 * (hasta 4 alternativas), detalle, cambio de estado y conversión en reserva.
 * Las reglas están en StaffQuoteService.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\CalendarDate;
use App\Domain\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ConvertQuoteForm;
use App\Http\Requests\Panel\StaffQuoteForm;
use App\Models\Category;
use App\Models\Client;
use App\Models\Extra;
use App\Models\Package;
use App\Models\QuoteRequest;
use App\Services\RequestService;
use App\Services\StaffQuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuoteController extends Controller
{
    public function __construct(private StaffQuoteService $quotes) {}

    /** Lista (las 200 más recientes), filtrable con ?estado=. */
    public function index(Request $request): View
    {
        $status = $request->query('estado');
        $status = array_key_exists((string) $status, RequestStatus::QUOTE_LABELS) ? $status : null;

        return view('panel.quotes.index', [
            'status' => $status,
            'quotes' => QuoteRequest::query()->when($status, fn ($q) => $q->where('status', $status))->latest()->limit(200)->get(),
        ]);
    }

    /** Armador de cotizaciones; acepta ?cliente=<id> para empezar con ese cliente. */
    public function create(Request $request): View
    {
        $client = $request->query('cliente') ? Client::query()->find($request->query('cliente')) : null;

        return view('panel.quotes.create', [
            'categories' => Category::query()->where('active', true)->orderBy('sort_order')->get(),
            // Primero los publicados; el equipo también puede cotizar los ocultos en la web.
            'packages' => Package::query()->orderByDesc('active')->orderBy('sort_order')->get(),
            'extras' => Extra::query()->where('active', true)->orderBy('sort_order')->get(),
            'client' => $client,
            'today' => CalendarDate::today(now()),
            'idempotencyKey' => old('idempotencyKey', (string) Str::uuid()),
        ]);
    }

    /** Crea la cotización y abre su detalle. */
    public function store(StaffQuoteForm $form): RedirectResponse
    {
        $result = $this->quotes->create($form->payload(), $form->user());

        return redirect()->route('panel.quotes.show', $result['id'])->with('created', true);
    }

    /** Detalle: cliente, evento, alternativas, conversión, estado e historial. */
    public function show(QuoteRequest $quote, RequestService $requests): View
    {
        return view('panel.quotes.show', [
            'quote' => $quote,
            'options' => StaffQuoteService::optionsOf($quote),
            'reservation' => $quote->reservation()->first(['id', 'code']),
            'events' => $requests->events('quote', $quote->id),
        ]);
    }

    /** Cambia el estado (con nota opcional para el historial). */
    public function status(Request $request, QuoteRequest $quote): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(RequestStatus::QUOTE_LABELS))],
            'note' => ['nullable', 'string', 'max:300'],
        ]);
        $this->quotes->changeStatus($quote, $data['status'], $request->user(), $data['note'] ?? null);

        return back()->with('success', 'Estado actualizado.');
    }

    /** Convierte en reserva y abre la reserva creada. */
    public function convert(ConvertQuoteForm $form, QuoteRequest $quote): RedirectResponse
    {
        $reservation = $this->quotes->convert($quote, $form->payload(), $form->user());

        return redirect()->route('panel.reservations.show', $reservation)
            ->with('success', 'Reserva creada desde la cotización. Queda «Pendiente de confirmación» hasta registrar el adelanto y confirmarla.');
    }
}
