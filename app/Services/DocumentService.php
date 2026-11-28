<?php

/**
 * Documentos PDF del estudio (SPEC cap. 40): cotizaciones y constancias de
 * pago o reembolso (los contratos están en ContractService).
 *
 * Se arman con los datos guardados (copia congelada de la cotización,
 * movimientos de pago), nunca recalculando con el catálogo de hoy: así el
 * PDF dice lo mismo que se ofreció o se cobró en su momento (cap. 40.4).
 *
 * Traslado de `documents.service.tsx`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Models\Package;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use DateTimeInterface;

class DocumentService
{
    public function __construct(private SettingsService $settings, private PdfService $pdf) {}

    /** "2026-11-06" → "viernes, 6 de noviembre de 2026". */
    public static function longDate(?string $date): string
    {
        $date = substr((string) $date, 0, 10);

        return CalendarDate::isValid($date) ? CalendarDate::format($date) : $date;
    }

    /** Instante → "31 de octubre de 2026" (en Lima). */
    public static function issuedOn(DateTimeInterface $at): string
    {
        $d = CalendarDate::today($at);
        [$y, $m, $day] = array_map('intval', explode('-', $d));

        return "{$day} de ".CalendarDate::monthName($m)." de {$y}";
    }

    /**
     * PDF de una cotización (A4 horizontal).
     *
     * @return array{file: string, fileName: string}
     */
    public function quote(QuoteRequest $quote): array
    {
        $options = $quote->options ?? [];
        if ($options === []) {
            // Cotización web: una sola opción. Duración, entrega y entregables
            // salen del paquete solo para mostrarlos; los importes son los guardados.
            $s = $quote->snapshot;
            $package = $quote->package_id ? Package::query()->find($quote->package_id) : null;
            $options = [[
                'id' => 'op-1',
                'label' => ($s['packageName'] ?? null) ? 'Tu elección' : 'Propuesta a medida',
                'packageId' => $quote->package_id,
                'packageName' => $s['packageName'] ?? 'Propuesta a medida',
                'categoryName' => $s['categoryName'] ?? null,
                'packagePriceCents' => $s['packagePriceCents'] ?? null,
                'regularPriceCents' => $package?->regular_price_cents,
                'duration' => $package?->duration,
                'delivery' => $package?->delivery,
                'deliverables' => $package?->deliverables ?? [],
                'extras' => $s['extras'] ?? [],
                'discountCents' => 0,
                'totalCents' => $s['totalCents'] ?? null,
                'depositPercent' => $package?->deposit_percent ?? 50,
                'depositCents' => $s['depositCents'] ?? null,
                'note' => ($s['packageName'] ?? null) ? null : 'Te enviaremos el precio de esta propuesta a medida por WhatsApp.',
            ]];
        }

        $data = [
            'site' => $this->settings->site(),
            'webUrl' => rtrim((string) config('app.url'), '/'),
            'code' => $quote->code,
            'issuedOn' => self::issuedOn($quote->created_at),
            'validUntil' => $quote->valid_until ? self::longDate($quote->valid_until) : null,
            'client' => ['name' => $quote->client_name, 'phone' => $quote->client_phone, 'email' => $quote->client_email],
            'event' => ['type' => $quote->event_type, 'date' => self::longDate($quote->event_date), 'location' => $quote->location, 'guests' => $quote->guests],
            'notes' => $quote->notes,
            'options' => $options,
            'acceptedOptionId' => $quote->accepted_option_id,
        ];

        return [
            'file' => $this->pdf->render('pdf.quote', ['d' => $data], 'A4', 'landscape'),
            'fileName' => "Cotizacion-{$quote->code}.pdf",
        ];
    }

    /**
     * Constancia de un pago o reembolso (A5). Su número es
     * "<código de reserva>-P<n>", con n = orden del movimiento en la reserva
     * (estable: los movimientos nunca se borran).
     *
     * @return array{file: string, fileName: string}
     */
    public function receipt(PaymentMovement $movement): array
    {
        $reservation = $movement->reservation;
        $all = PaymentMovement::query()->where('reservation_id', $reservation->id)->orderBy('created_at')->orderBy('id')->get();
        $position = $all->search(fn ($m) => $m->id === $movement->id);
        // Pagado hasta este movimiento inclusive (sin anulados), por orden de registro.
        $paidToDate = $all->take($position + 1)->whereNull('voided_at')
            ->sum(fn ($m) => $m->kind === 'pago' ? $m->amount_cents : -$m->amount_cents);
        $total = $reservation->pricing['totalCents'] ?? null;
        $number = "{$reservation->code}-P".($position + 1);

        $data = [
            'site' => $this->settings->site(),
            'number' => $number,
            'issuedOn' => self::issuedOn(now()),
            'kind' => $movement->kind,
            'amountCents' => $movement->amount_cents,
            'paidOn' => self::longDate($movement->paid_on),
            'method' => $movement->method,
            'operationNumber' => $movement->operation_number,
            'note' => $movement->note,
            'registeredBy' => $movement->user?->name,
            'voided' => $movement->voided_at ? ['reason' => $movement->void_reason] : null,
            'client' => ['name' => $reservation->client_name, 'phone' => $reservation->client_phone],
            'reservation' => [
                'code' => $reservation->code,
                'service' => collect([$reservation->service_name, $reservation->package_name])->filter()->join(' · '),
                'eventDate' => self::longDate($reservation->event_date),
            ],
            'totals' => ['totalCents' => $total, 'paidToDateCents' => $paidToDate, 'balanceCents' => $total === null ? null : $total - $paidToDate],
        ];

        return [
            'file' => $this->pdf->render('pdf.receipt', ['d' => $data], 'A5', 'portrait'),
            'fileName' => "Constancia-{$number}.pdf",
        ];
    }
}
