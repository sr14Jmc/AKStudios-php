<?php

/**
 * Reglas de "Mi Espacio AK" (/mi-espacio-ak), el espacio privado donde el
 * cliente sigue su reserva, pagos y galería (SPEC cap. 33.11; traslado del
 * portal de la Suite V4.8 de WordPress).
 *
 * - Se entra con el código de la reserva y el WhatsApp registrado, completo
 *   o solo sus últimos 4 dígitos (como en el WordPress).
 * - El acceso queda recordado 24 horas en ese navegador.
 */

namespace App\Domain;

final class ClientPortal
{
    /** Horas que dura el acceso en un navegador. */
    public const SESSION_HOURS = 24;

    /** Etapas de la reserva que ve el cliente, en orden. */
    public const STEPS = [
        'nueva' => ['Recibida', 'Tu solicitud llegó al estudio.'],
        'contactada' => ['Contactada', 'Te escribimos para coordinar.'],
        'pendiente' => ['Por confirmar', 'Falta el adelanto o un último detalle.'],
        'confirmada' => ['Confirmada', '¡Tu fecha está reservada!'],
        'finalizada' => ['Finalizada', 'Gracias por confiar en nosotros.'],
    ];

    /** Cómo ve el cliente cada estado de su galería. */
    public const GALLERY_LABELS = [
        'abierta' => 'Elige tus fotos',
        'enviada' => 'Selección recibida',
        'en_edicion' => 'Edición en proceso',
        'lista' => 'Lista para descargar',
    ];

    /** Cómo ve el cliente el estado de sus pagos. */
    public const PAYMENT_LABELS = [
        'pendiente' => 'Pendiente',
        'parcial' => 'Pago parcial',
        'pagado' => 'Pagado',
        'saldo_a_favor' => 'Saldo a tu favor',
        'sin_precio' => 'Por definir',
    ];

    /**
     * ¿El número escrito corresponde al registrado? Vale el número completo
     * (con o sin +51, espacios o guiones) o solo sus últimos 4 dígitos.
     */
    public static function phoneMatches(string $registered, string $typed): bool
    {
        $digits = (string) preg_replace('/\D/', '', $typed);
        $stored = (string) preg_replace('/\D/', '', $registered);
        if (strlen($stored) < 4) {
            return false;
        }
        if (strlen($digits) === 4) {
            return hash_equals(substr($stored, -4), $digits);
        }

        return strlen($digits) >= 7 && hash_equals(Clients::phoneKey($registered), Clients::phoneKey($typed));
    }

    /** Posición de un estado en las etapas (-1 si la reserva está cancelada). */
    public static function stepIndex(string $status): int
    {
        $index = array_search($status, array_keys(self::STEPS), true);

        return $index === false ? -1 : (int) $index;
    }
}
