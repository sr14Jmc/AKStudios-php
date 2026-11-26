<?php

/**
 * Pagos, reembolsos y saldo de una reserva (SPEC cap. 13). No se mezclan:
 * - precio acordado (total), adelanto requerido, pago registrado (dinero
 *   recibido), reembolso (devuelto: resta) y saldo = total − (pagos − reembolsos).
 * Un movimiento anulado se conserva para la auditoría pero no cuenta.
 * No procesa cobros bancarios ni emite comprobantes SUNAT (cap. 13.6).
 *
 * Traslado de `codigo/packages/core/src/payments.ts`.
 */

namespace App\Domain;

final class Payments
{
    public const KIND_LABELS = ['pago' => 'Pago', 'reembolso' => 'Reembolso'];

    public const METHOD_LABELS = [
        'efectivo' => 'Efectivo',
        'yape' => 'Yape',
        'plin' => 'Plin',
        'transferencia' => 'Transferencia',
        'tarjeta' => 'Tarjeta',
        'otro' => 'Otro',
    ];

    public const STATUS_LABELS = [
        'sin_precio' => 'Sin precio acordado',
        'pendiente' => 'Pendiente de pago',
        'parcial' => 'Pago parcial',
        'pagado' => 'Pagado',
        'saldo_a_favor' => 'Saldo a favor del cliente',
    ];

    /**
     * Cobrado, saldo y estado de pago de una reserva.
     *
     * @param  iterable<array{kind: string, amountCents: int, voided: bool}>  $movements
     * @return array{paidCents: int, refundedCents: int, netCents: int, balanceCents: ?int, depositMet: ?bool, status: string}
     */
    public static function summarize(?int $totalCents, ?int $depositCents, iterable $movements): array
    {
        $paid = 0;
        $refunded = 0;
        foreach ($movements as $m) {
            if ($m['voided']) {
                continue;
            }
            $m['kind'] === 'pago' ? $paid += $m['amountCents'] : $refunded += $m['amountCents'];
        }
        $net = $paid - $refunded;

        if ($totalCents === null) {
            return ['paidCents' => $paid, 'refundedCents' => $refunded, 'netCents' => $net, 'balanceCents' => null, 'depositMet' => null, 'status' => 'sin_precio'];
        }

        $balance = $totalCents - $net;
        $status = match (true) {
            $balance < 0 => 'saldo_a_favor',
            $balance === 0 => 'pagado',
            $net > 0 => 'parcial',
            default => 'pendiente',
        };

        return [
            'paidCents' => $paid,
            'refundedCents' => $refunded,
            'netCents' => $net,
            'balanceCents' => $balance,
            'depositMet' => $depositCents === null ? null : $net >= $depositCents,
            'status' => $status,
        ];
    }
}
