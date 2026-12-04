<?php

/**
 * Recordatorios del día (SPEC cap. 21.3): qué hay que hacer hoy para no
 * perder ventas ni cobros. Se calculan con los datos actuales; solo se guarda
 * "ya lo atendí" hasta una fecha. Del más urgente al menos:
 * - saldo_vencido: el evento ya pasó y aún se debe;
 * - sin_atender: solicitud o cotización nueva sin responder;
 * - adelanto: reserva con precio cuyo adelanto no se cubre;
 * - saldo: falta el saldo y el evento es en ≤ 7 días;
 * - cotizacion_vence: cotización activa que vence en ≤ 2 días;
 * - seguimiento: cotización enviada hace ≥ 2 días sin respuesta;
 * - evento: evento en ≤ 7 días ya pagado (confirmar hora y lugar);
 * - galeria_vencida: el plazo para elegir fotos venció sin selección (la
 *   galería se cerró sola): dar más plazo o eliminarla;
 * - galeria_recibida: el cliente envió su selección (pasar a edición);
 * - galeria_por_vence: al cliente le queda ≤ 1 día para elegir.
 * Cada uno trae su mensaje de WhatsApp listo (el envío es manual).
 *
 * Traslado de `codigo/packages/core/src/reminders.ts`.
 */

namespace App\Domain;

final class Reminders
{
    public const BALANCE_REMINDER_DAYS = 7;

    public const EVENT_REMINDER_DAYS = 7;

    public const QUOTE_FOLLOW_UP_DAYS = 2;

    public const QUOTE_EXPIRY_WARNING_DAYS = 2;

    public const KIND_LABELS = [
        'saldo_vencido' => 'Saldo vencido',
        'sin_atender' => 'Sin atender',
        'adelanto' => 'Adelanto pendiente',
        'saldo' => 'Saldo antes del evento',
        'cotizacion_vence' => 'Cotización por vencer',
        'seguimiento' => 'Seguimiento',
        'evento' => 'Evento próximo',
        'galeria_vencida' => 'Galería vencida',
        'galeria_recibida' => 'Selección recibida',
        'galeria_por_vence' => 'Galería por vencer',
    ];

    /** Por cuántos días se oculta al marcarlo como hecho. */
    public const SNOOZE_DAYS = [
        'saldo_vencido' => 3,
        'sin_atender' => 1,
        'adelanto' => 3,
        'saldo' => 2,
        'cotizacion_vence' => 1,
        'seguimiento' => 3,
        // Un evento próximo se atiende una sola vez (hasta que pase).
        'evento' => self::EVENT_REMINDER_DAYS + 1,
        'galeria_vencida' => 2,
        'galeria_recibida' => 3,
        'galeria_por_vence' => 1,
    ];

    private const ACTIVE_RESERVATION = ['nueva', 'contactada', 'pendiente', 'confirmada'];

    private const OPEN_QUOTE = ['en_revision', 'enviada'];

    private const PRIORITY_ORDER = ['alta' => 0, 'media' => 1, 'baja' => 2];

    /** "hoy", "mañana", "ayer", "en 3 días", "hace 2 días". */
    public static function relativeDays(int $days): string
    {
        return match (true) {
            $days === 0 => 'hoy',
            $days === 1 => 'mañana',
            $days === -1 => 'ayer',
            $days > 0 => "en {$days} días",
            default => 'hace '.(-$days).' días',
        };
    }

    /**
     * Recordatorios de hoy, ordenados por urgencia. `dismissed` son las claves
     * atendidas cuyo plazo aún no vence.
     *
     * @param  list<array<string, mixed>>  $reservations  id, code, status, clientName, clientPhone, serviceName, eventDate, startTime, location, totalCents, depositCents, movements[{kind, amountCents}]
     * @param  list<array<string, mixed>>  $quotes  id, code, status, clientName, clientPhone, eventType, eventDate, validUntil, createdOn, updatedOn, converted
     * @param  list<string>  $dismissed
     * @param  list<array<string, mixed>>  $galleries  id, title, status, clientName, clientPhone, deadlineOn, deadlineText, expired (bool), submittedOn, picked, purgeOn
     * @return list<array<string, mixed>>
     */
    public static function build(string $today, string $studioName, array $reservations, array $quotes, array $dismissed = [], array $galleries = []): array
    {
        $hello = fn (string $name) => 'Hola '.self::first($name).", te saludamos de {$studioName} 📸";
        $soles = fn (int $cents) => Money::of($cents)->format();
        $long = fn (string $d) => CalendarDate::format($d);
        $list = [];

        foreach ($reservations as $r) {
            if (! in_array($r['status'], self::ACTIVE_RESERVATION, true)) {
                continue;
            }
            $daysLeft = CalendarDate::diffDays($today, $r['eventDate']);
            $base = [
                'entity' => ['type' => 'reservation', 'id' => $r['id'], 'code' => $r['code'], 'status' => $r['status']],
                'client' => ['name' => $r['clientName'], 'phone' => $r['clientPhone']],
                'dueDate' => $r['eventDate'],
                'daysLeft' => $daysLeft,
            ];
            $when = $long($r['eventDate']).' ('.self::relativeDays($daysLeft).')';

            if ($r['status'] === 'nueva') {
                $list[] = $base + [
                    'key' => "sin_atender:{$r['id']}", 'kind' => 'sin_atender', 'priority' => 'alta',
                    'title' => "Responder solicitud de {$r['clientName']}",
                    'detail' => ($r['serviceName'] ?? 'Reserva')." para el {$when}. Aún no se le contacta.",
                    'amountCents' => null,
                    'message' => implode("\n", [
                        $hello($r['clientName']),
                        "Recibimos tu solicitud de reserva {$r['code']} para el {$long($r['eventDate'])}. ¡Gracias por elegirnos!",
                        'Queremos confirmar algunos detalles contigo: ¿a qué hora sería y en qué lugar?',
                    ]),
                ];

                continue;
            }

            $s = Payments::summarize($r['totalCents'], $r['depositCents'], array_map(fn ($m) => $m + ['voided' => false], $r['movements']));
            $balance = $s['balanceCents'] ?? 0;

            if ($s['balanceCents'] !== null && $balance > 0 && $daysLeft < 0) {
                $list[] = $base + [
                    'key' => "saldo_vencido:{$r['id']}", 'kind' => 'saldo_vencido', 'priority' => 'alta',
                    'title' => "Cobrar saldo vencido de {$r['clientName']}",
                    'detail' => "El evento fue el {$when}. Saldo pendiente: {$soles($balance)}.",
                    'amountCents' => $balance,
                    'message' => implode("\n", [
                        $hello($r['clientName']),
                        "Gracias por confiar en nosotros para tu evento del {$long($r['eventDate'])}.",
                        "Te recordamos que tu reserva {$r['code']} tiene un saldo pendiente de {$soles($balance)}. Puedes pagar por Yape, transferencia o en efectivo y enviarnos el comprobante por aquí.",
                    ]),
                ];

                continue;
            }
            if ($daysLeft < 0) {
                continue;
            }

            if ($s['depositMet'] === false) {
                $missing = max(($r['depositCents'] ?? 0) - $s['netCents'], 0);
                $list[] = $base + [
                    'key' => "adelanto:{$r['id']}", 'kind' => 'adelanto', 'priority' => $daysLeft <= 14 ? 'alta' : 'media',
                    'title' => "Adelanto pendiente de {$r['clientName']}",
                    'detail' => "Faltan {$soles($missing)} del adelanto. Evento: {$when}.",
                    'amountCents' => $missing,
                    'message' => implode("\n", [
                        $hello($r['clientName']),
                        "Para asegurar tu fecha del {$long($r['eventDate'])} (reserva {$r['code']}) falta completar el adelanto de {$soles($missing)}.",
                        'Puedes pagar por Yape, transferencia o en efectivo y enviarnos el comprobante por aquí. ¡Gracias!',
                    ]),
                ];

                continue;
            }

            if ($balance > 0 && $daysLeft <= self::BALANCE_REMINDER_DAYS) {
                $list[] = $base + [
                    'key' => "saldo:{$r['id']}", 'kind' => 'saldo', 'priority' => $daysLeft <= 2 ? 'alta' : 'media',
                    'title' => "Saldo de {$r['clientName']} antes del evento",
                    'detail' => "Saldo: {$soles($balance)}. Evento: {$when}.",
                    'amountCents' => $balance,
                    'message' => implode("\n", [
                        $hello($r['clientName']),
                        "¡Ya falta poco para tu evento del {$long($r['eventDate'])}! Te recordamos que el saldo de tu reserva {$r['code']} es de {$soles($balance)} y se paga el día del evento.",
                        'Si prefieres adelantarlo, puedes pagar por Yape o transferencia y enviarnos el comprobante por aquí.',
                    ]),
                ];

                continue;
            }

            if ($daysLeft <= self::EVENT_REMINDER_DAYS) {
                $missing = implode(' y ', array_filter([! $r['startTime'] ? 'la hora' : null, ! $r['location'] ? 'el lugar' : null]));
                $confirmed = $r['status'] === 'confirmada';
                $list[] = $base + [
                    'key' => "evento:{$r['id']}:{$r['eventDate']}", 'kind' => 'evento',
                    'priority' => $daysLeft <= 1 || ! $confirmed ? 'alta' : 'baja',
                    'title' => $confirmed ? "Confirmar detalles con {$r['clientName']}" : "Reserva sin confirmar: {$r['clientName']}",
                    'detail' => ($r['serviceName'] ?? 'Evento')." el {$when}.".($missing ? " Falta {$missing}." : '').(! $confirmed ? ' La reserva aún no está confirmada.' : ''),
                    'amountCents' => null,
                    'message' => implode("\n", [
                        $hello($r['clientName']),
                        "Te escribimos para coordinar tu evento del {$long($r['eventDate'])} (reserva {$r['code']}).",
                        $missing ? "¿Nos confirmas {$missing}?" : 'Te confirmamos: '.($r['startTime'] ? "a las {$r['startTime']}" : '').($r['location'] ? " en {$r['location']}" : '').'. ¿Todo sigue igual?',
                    ]),
                ];
            }
        }

        foreach ($quotes as $q) {
            if (! in_array($q['status'], self::OPEN_QUOTE, true) || $q['converted']) {
                continue;
            }
            $base = [
                'entity' => ['type' => 'quote', 'id' => $q['id'], 'code' => $q['code'], 'status' => $q['status']],
                'client' => ['name' => $q['clientName'], 'phone' => $q['clientPhone']],
                'amountCents' => null,
            ];
            $type = mb_strtolower($q['eventType']);

            if ($q['status'] === 'en_revision') {
                $age = CalendarDate::diffDays($q['createdOn'], $today);
                $list[] = $base + [
                    'key' => "sin_atender:{$q['id']}", 'kind' => 'sin_atender', 'priority' => $age >= 1 ? 'alta' : 'media',
                    'title' => "Responder cotización de {$q['clientName']}",
                    'detail' => "{$q['eventType']} para el {$long($q['eventDate'])}. Llegó ".self::relativeDays(-$age).'.',
                    'dueDate' => $q['eventDate'],
                    'daysLeft' => CalendarDate::diffDays($today, $q['eventDate']),
                    'message' => implode("\n", [
                        $hello($q['clientName']),
                        "Recibimos tu solicitud de cotización {$q['code']} para tu {$type} del {$long($q['eventDate'])}. En breve te enviamos la propuesta con el detalle. ¡Gracias por escribirnos!",
                    ]),
                ];

                continue;
            }

            // "enviada": ¿vence pronto o toca hacer seguimiento?
            if ($q['validUntil']) {
                $left = CalendarDate::diffDays($today, $q['validUntil']);
                if ($left >= 0 && $left <= self::QUOTE_EXPIRY_WARNING_DAYS) {
                    $list[] = $base + [
                        'key' => "cotizacion_vence:{$q['id']}", 'kind' => 'cotizacion_vence', 'priority' => 'alta',
                        'title' => "La cotización de {$q['clientName']} vence ".self::relativeDays($left),
                        'detail' => "{$q['code']} · {$q['eventType']} del {$long($q['eventDate'])}. Válida hasta el {$long($q['validUntil'])}.",
                        'dueDate' => $q['validUntil'],
                        'daysLeft' => $left,
                        'message' => implode("\n", [
                            $hello($q['clientName']),
                            "Tu cotización {$q['code']} para tu {$type} del {$long($q['eventDate'])} es válida hasta el {$long($q['validUntil'])}.",
                            '¿Pudiste revisarla? Si tienes dudas o quieres ajustar algo, con gusto te ayudamos. Para separar la fecha solo se necesita el adelanto.',
                        ]),
                    ];

                    continue;
                }
                if ($left < 0) {
                    continue; // vencida: se marca a mano como "vencida"
                }
            }
            $waiting = CalendarDate::diffDays($q['updatedOn'], $today);
            if ($waiting >= self::QUOTE_FOLLOW_UP_DAYS) {
                $list[] = $base + [
                    'key' => "seguimiento:{$q['id']}", 'kind' => 'seguimiento', 'priority' => 'media',
                    'title' => "Hacer seguimiento a {$q['clientName']}",
                    'detail' => "Se envió la cotización {$q['code']} ".self::relativeDays(-$waiting).' y no hay respuesta.',
                    'dueDate' => $q['eventDate'],
                    'daysLeft' => CalendarDate::diffDays($today, $q['eventDate']),
                    'message' => implode("\n", [
                        $hello($q['clientName']),
                        "¿Pudiste revisar la cotización {$q['code']} para tu {$type} del {$long($q['eventDate'])}?",
                        'Si tienes alguna duda o quieres que ajustemos algo, aquí estamos. ¡Nos encantaría acompañarte!',
                    ]),
                ];
            }
        }

        $list = [...$list, ...self::galleries($today, $hello, $galleries)];
        $list = array_values(array_filter($list, fn ($r) => ! in_array($r['key'], $dismissed, true)));
        usort($list, fn ($a, $b) => self::PRIORITY_ORDER[$a['priority']] <=> self::PRIORITY_ORDER[$b['priority']] ?: $a['daysLeft'] <=> $b['daysLeft']);

        return $list;
    }

    /** Hasta qué día se oculta un recordatorio marcado como atendido. */
    public static function snoozeUntil(string $kind, string $today, ?int $days = null): string
    {
        return CalendarDate::addDays($today, ($days ?? self::SNOOZE_DAYS[$kind]) - 1);
    }

    /**
     * Avisos de galerías: plazo vencido sin selección, selección recibida y
     * plazo por vencer.
     *
     * @param  list<array<string, mixed>>  $galleries
     * @return list<array<string, mixed>>
     */
    private static function galleries(string $today, \Closure $hello, array $galleries): array
    {
        $list = [];
        foreach ($galleries as $g) {
            $base = [
                'entity' => ['type' => 'gallery', 'id' => $g['id'], 'code' => $g['title'], 'status' => $g['status']],
                'client' => ['name' => $g['clientName'], 'phone' => $g['clientPhone']],
                'amountCents' => null,
            ];
            if ($g['expired']) {
                $purgeOn = $g['purgeOn'] ?? $today;
                $list[] = $base + [
                    'key' => "galeria_vencida:{$g['id']}", 'kind' => 'galeria_vencida', 'priority' => 'alta',
                    'title' => "{$g['clientName']} no eligió sus fotos a tiempo",
                    'detail' => "Galería «{$g['title']}»: venció el plazo y se cerró sola. Dale ".Galleries::SELECTION_DAYS.' días más o elimínala; si no, sus fotos se borran el '.CalendarDate::format($purgeOn).'.',
                    'dueDate' => $purgeOn,
                    'daysLeft' => CalendarDate::diffDays($today, $purgeOn),
                    'message' => implode("
", [
                        $hello($g['clientName']),
                        "El plazo para elegir tus fotos de «{$g['title']}» terminó y aún no recibimos tu selección.",
                        '¿Necesitas unos días más? Avísanos y te volvemos a abrir la galería.',
                    ]),
                ];
            } elseif ($g['status'] === 'enviada' && $g['submittedOn']) {
                $list[] = $base + [
                    'key' => "galeria_recibida:{$g['id']}", 'kind' => 'galeria_recibida', 'priority' => 'media',
                    'title' => "{$g['clientName']} eligió sus fotos",
                    'detail' => "Galería «{$g['title']}»: {$g['picked']} fotos elegidas. Descarga la lista y pásala a edición.",
                    'dueDate' => $g['submittedOn'],
                    'daysLeft' => CalendarDate::diffDays($today, $g['submittedOn']),
                    'message' => implode("
", [
                        $hello($g['clientName']),
                        "¡Recibimos tu selección de {$g['picked']} fotos de «{$g['title']}»! Ya empezamos a editarlas y te avisamos por aquí cuando estén listas.",
                    ]),
                ];
            } elseif ($g['status'] === 'abierta' && $g['deadlineOn'] && CalendarDate::diffDays($today, $g['deadlineOn']) <= 1) {
                $list[] = $base + [
                    'key' => "galeria_por_vence:{$g['id']}", 'kind' => 'galeria_por_vence', 'priority' => 'media',
                    'title' => "A {$g['clientName']} se le acaba el plazo para elegir",
                    'detail' => "Galería «{$g['title']}»: tiene hasta el {$g['deadlineText']} y aún no envía su selección.",
                    'dueDate' => $g['deadlineOn'],
                    'daysLeft' => CalendarDate::diffDays($today, $g['deadlineOn']),
                    'message' => implode("
", [
                        $hello($g['clientName']),
                        "Te recordamos que tienes hasta el {$g['deadlineText']} para elegir tus fotos de «{$g['title']}». Entra con tu enlace y tu clave y presiona «Enviar mi selección». ¡No te quedes sin elegir!",
                    ]),
                ];
            }
        }

        return $list;
    }

    /** Nombre de pila para el saludo. */
    private static function first(string $name): string
    {
        return preg_split('/\s+/', trim($name))[0] ?? $name;
    }
}
