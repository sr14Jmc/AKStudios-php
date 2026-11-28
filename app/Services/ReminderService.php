<?php

/**
 * Recordatorios del día (SPEC cap. 21.3): arma los datos que necesita
 * Domain\Reminders::build (reservas activas con sus pagos válidos y
 * cotizaciones abiertas) y guarda cuáles ya se atendieron.
 *
 * Al marcar uno como enviado por WhatsApp queda una nota en el historial de
 * la reserva o cotización: así se sabe quién recordó qué y cuándo.
 *
 * Traslado de `reminders.service.ts`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Domain\Reminders;
use App\Exceptions\RequestRejected;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use App\Models\ReminderDismissal;
use App\Models\ReservationRequest;
use App\Models\User;

class ReminderService
{
    public function __construct(private SettingsService $settings, private RequestService $requests) {}

    /**
     * Recordatorios pendientes de hoy (sin los atendidos cuyo plazo sigue vigente).
     *
     * @return array{today: string, items: list<array<string, mixed>>}
     */
    public function pending(): array
    {
        $today = CalendarDate::today(now());
        $hidden = ReminderDismissal::query()->where('until', '>=', $today)->pluck('key')->all();

        return ['today' => $today, 'items' => $this->all($today, $hidden)];
    }

    /** Cuántos hay pendientes (contador del menú). */
    public function count(): int
    {
        return count($this->pending()['items']);
    }

    /**
     * Marca un recordatorio como atendido hasta una fecha (si sigue pendiente
     * después, vuelve). Con `$sent` deja la nota en el historial.
     *
     * @throws RequestRejected si el recordatorio ya no existe
     */
    public function dismiss(string $key, bool $sent, ?int $days, User $user): string
    {
        $today = CalendarDate::today(now());
        $reminder = collect($this->all($today))->firstWhere('key', $key);
        if (! $reminder) {
            throw new RequestRejected('NOT_FOUND', 404, 'Ese recordatorio ya no está pendiente.');
        }
        $until = Reminders::snoozeUntil($reminder['kind'], $today, $days);
        ReminderDismissal::query()->updateOrCreate(['key' => $key], ['until' => $until, 'sent' => $sent, 'user_id' => $user->id]);
        if ($sent) {
            $e = $reminder['entity'];
            $this->requests->recordEvent($e['type'], $e['id'], $e['status'], $e['status'],
                'Recordatorio por WhatsApp: '.mb_strtolower(Reminders::KIND_LABELS[$reminder['kind']]).'.', $user->id);
        }

        return $until;
    }

    /**
     * Todos los recordatorios de hoy.
     *
     * @param  list<string>  $dismissed  claves que no se muestran
     * @return list<array<string, mixed>>
     */
    private function all(string $today, array $dismissed = []): array
    {
        $reservations = ReservationRequest::query()->whereIn('status', ['nueva', 'contactada', 'pendiente', 'confirmada'])->get();
        $movements = PaymentMovement::query()->whereNull('voided_at')->whereIn('reservation_id', $reservations->pluck('id'))->get()->groupBy('reservation_id');
        $quotes = QuoteRequest::query()->whereIn('status', ['en_revision', 'enviada'])->get();
        // Una cotización con reserva ya no necesita seguimiento.
        $converted = ReservationRequest::query()->whereNotNull('quote_id')->pluck('quote_id')->flip();
        $day = fn ($v) => $v === null ? null : substr((string) $v, 0, 10);

        return Reminders::build($today, $this->settings->site()['name'],
            $reservations->map(fn ($r) => [
                'id' => $r->id, 'code' => $r->code, 'status' => $r->status, 'clientName' => $r->client_name, 'clientPhone' => $r->client_phone,
                'serviceName' => $r->service_name, 'eventDate' => $day($r->event_date), 'startTime' => $r->start_time, 'location' => $r->location,
                'totalCents' => $r->pricing['totalCents'] ?? null, 'depositCents' => $r->pricing['depositCents'] ?? null,
                'movements' => ($movements[$r->id] ?? collect())->map(fn ($m) => ['kind' => $m->kind, 'amountCents' => $m->amount_cents])->values()->all(),
            ])->all(),
            $quotes->map(fn ($q) => [
                'id' => $q->id, 'code' => $q->code, 'status' => $q->status, 'clientName' => $q->client_name, 'clientPhone' => $q->client_phone,
                'eventType' => $q->event_type, 'eventDate' => $day($q->event_date), 'validUntil' => $day($q->valid_until),
                'createdOn' => CalendarDate::today($q->created_at), 'updatedOn' => CalendarDate::today($q->updated_at),
                'converted' => isset($converted[$q->id]),
            ])->all(),
            $dismissed,
        );
    }
}
