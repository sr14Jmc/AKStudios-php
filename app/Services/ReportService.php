<?php

/**
 * Reportes del negocio (SPEC cap. 21) para el panel:
 * - cobrado neto por FECHA REAL DE PAGO (pagos − reembolsos, sin anulados),
 *   por día o por mes y por medio de pago;
 * - reservas del rango (por fecha del evento) agrupadas por servicio;
 * - cotizaciones recibidas en el rango y cuántas se convirtieron;
 * - saldos por cobrar a hoy (reservas activas con saldo > 0).
 * También genera el CSV de pagos para el contador.
 *
 * Un estudio maneja cientos de registros, no millones: se leen las filas y
 * se agrupan en memoria con las reglas de Domain\Reports y Domain\Payments.
 *
 * Traslado de `reports.service.ts`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Domain\Payments;
use App\Domain\Reports;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;

class ReportService
{
    /**
     * Reporte del rango (fechas en hora de Lima, ambas incluidas).
     *
     * @return array<string, mixed>
     */
    public function build(string $from, string $to): array
    {
        $bucket = Reports::bucketFor($from, $to);
        $today = CalendarDate::today(now());
        $valid = PaymentMovement::query()->whereNull('voided_at')->get();
        $reservations = ReservationRequest::query()->get();
        $quotes = QuoteRequest::query()->get(['id', 'source', 'created_at']);
        $signed = fn (PaymentMovement $m) => $m->kind === 'pago' ? $m->amount_cents : -$m->amount_cents;
        $day = fn ($value) => substr((string) $value, 0, 10);

        // ── Cobrado por fecha real de pago ──
        $inRange = $valid->filter(fn ($m) => $day($m->paid_on) >= $from && $day($m->paid_on) <= $to);
        $series = [];
        foreach (Reports::bucketKeys($from, $to, $bucket) as $key) {
            $series[$key] = ['key' => $key, 'netCents' => 0, 'count' => 0];
        }
        $byMethod = [];
        $payments = $refunds = $paymentsCount = 0;
        foreach ($inRange as $m) {
            if ($m->kind === 'pago') {
                $payments += $m->amount_cents;
                $paymentsCount++;
            } else {
                $refunds += $m->amount_cents;
            }
            $key = Reports::bucketKey($day($m->paid_on), $bucket);
            if (isset($series[$key])) {
                $series[$key]['netCents'] += $signed($m);
                $series[$key]['count']++;
            }
            $byMethod[$m->method] ??= ['method' => $m->method, 'netCents' => 0, 'count' => 0];
            $byMethod[$m->method]['netCents'] += $signed($m);
            $byMethod[$m->method]['count']++;
        }
        usort($byMethod, fn ($a, $b) => $b['netCents'] <=> $a['netCents']);

        // ── Neto cobrado por reserva (de siempre, para saldos y servicios) ──
        $netByReservation = [];
        foreach ($valid as $m) {
            $netByReservation[$m->reservation_id] = ($netByReservation[$m->reservation_id] ?? 0) + $signed($m);
        }

        // ── Reservas del rango por fecha del evento ──
        $ofRange = $reservations->filter(fn ($r) => $day($r->event_date) >= $from && $day($r->event_date) <= $to);
        $active = $ofRange->where('status', '!=', 'cancelada');
        $byService = [];
        foreach ($active as $r) {
            $name = $r->service_name ?? 'Sin servicio';
            $byService[$name] ??= ['serviceName' => $name, 'count' => 0, 'agreedCents' => 0, 'collectedCents' => 0];
            $byService[$name]['count']++;
            $byService[$name]['agreedCents'] += $r->pricing['totalCents'] ?? 0;
            $byService[$name]['collectedCents'] += $netByReservation[$r->id] ?? 0;
        }
        usort($byService, fn ($a, $b) => [$b['agreedCents'], $b['count']] <=> [$a['agreedCents'], $a['count']]);

        // ── Cotizaciones recibidas en el rango (día de Lima) ──
        $converted = $reservations->pluck('quote_id')->filter()->flip();
        $quotesInRange = $quotes->filter(function ($q) use ($from, $to) {
            $d = CalendarDate::today($q->created_at);

            return $d >= $from && $d <= $to;
        });

        // ── Saldos por cobrar a hoy ──
        $receivables = [];
        foreach ($reservations as $r) {
            if ($r->status === 'cancelada' || ! $r->pricing) {
                continue;
            }
            $s = Payments::summarize($r->pricing['totalCents'], $r->pricing['depositCents'] ?? null,
                $valid->where('reservation_id', $r->id)->map(fn ($m) => ['kind' => $m->kind, 'amountCents' => $m->amount_cents, 'voided' => false]));
            if ($s['balanceCents'] === null || $s['balanceCents'] <= 0) {
                continue;
            }
            $receivables[] = [
                'id' => $r->id, 'code' => $r->code, 'clientName' => $r->client_name, 'clientPhone' => $r->client_phone,
                'serviceName' => $r->service_name, 'packageName' => $r->package_name, 'eventDate' => $day($r->event_date),
                'status' => $r->status, 'totalCents' => $r->pricing['totalCents'], 'depositCents' => $r->pricing['depositCents'] ?? null,
                'netCents' => $s['netCents'], 'balanceCents' => $s['balanceCents'], 'depositMet' => $s['depositMet'],
                'overdue' => $day($r->event_date) < $today,
            ];
        }
        usort($receivables, fn ($a, $b) => strcmp($a['eventDate'], $b['eventDate']));

        return [
            'range' => ['from' => $from, 'to' => $to, 'bucket' => $bucket],
            'collected' => [
                'netCents' => $payments - $refunds,
                'paymentsCents' => $payments,
                'refundsCents' => $refunds,
                'paymentsCount' => $paymentsCount,
                'refundsCount' => $inRange->count() - $paymentsCount,
                'byMethod' => $byMethod,
                'series' => array_values($series),
            ],
            'reservations' => [
                'count' => $active->count(),
                'agreedCents' => $active->sum(fn ($r) => $r->pricing['totalCents'] ?? 0),
                'withoutPrice' => $active->filter(fn ($r) => ! $r->pricing)->count(),
                'cancelled' => $ofRange->count() - $active->count(),
                'byService' => $byService,
            ],
            'quotes' => [
                'count' => $quotesInRange->count(),
                'converted' => $quotesInRange->filter(fn ($q) => isset($converted[$q->id]))->count(),
                'fromWeb' => $quotesInRange->where('source', 'web')->count(),
                'fromPanel' => $quotesInRange->where('source', 'panel')->count(),
            ],
            'receivables' => [
                'totalCents' => array_sum(array_column($receivables, 'balanceCents')),
                'count' => count($receivables),
                'items' => $receivables,
            ],
        ];
    }

    /**
     * CSV de los movimientos con fecha de pago en el rango (también los
     * anulados, marcados, para que cuadre con el historial). Lleva BOM para
     * que Excel respete las tildes.
     */
    public function paymentsCsv(string $from, string $to): string
    {
        $cell = fn ($value) => '"'.str_replace('"', '""', (string) ($value ?? '')).'"';
        $rows = PaymentMovement::query()->with(['reservation:id,code,client_name', 'user:id,name'])
            ->whereBetween('paid_on', [$from, $to])->orderBy('paid_on')->orderBy('created_at')->get();
        $lines = [implode(',', array_map($cell, ['Fecha de pago', 'Reserva', 'Cliente', 'Tipo', 'Medio', 'N.º de operación', 'Importe (S/)', 'Estado', 'Registrado por', 'Nota']))];
        foreach ($rows as $m) {
            $lines[] = implode(',', array_map($cell, [
                substr((string) $m->paid_on, 0, 10),
                $m->reservation?->code,
                $m->reservation?->client_name,
                Payments::KIND_LABELS[$m->kind] ?? $m->kind,
                Payments::METHOD_LABELS[$m->method] ?? $m->method,
                $m->operation_number,
                number_format(($m->kind === 'pago' ? 1 : -1) * $m->amount_cents / 100, 2, '.', ''),
                $m->voided_at ? 'Anulado: '.($m->void_reason ?? '') : 'Válido',
                $m->user?->name,
                $m->note,
            ]));
        }

        return "\u{FEFF}".implode("\r\n", $lines)."\r\n";
    }
}
