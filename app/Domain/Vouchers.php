<?php

/**
 * Canje de vale al reservar: en vez de un paquete, el cliente elige
 * "Canjear vale" y escribe el código de su vale (regalo, sorteo, campaña…).
 * La web no lo valida contra una lista: el estudio lo verifica al confirmar
 * la reserva, igual que el precio.
 */

namespace App\Domain;

final class Vouchers
{
    /** Valor especial del campo "Paquete" en el formulario de reserva. */
    public const PACKAGE_ID = 'canje-vale';

    /** Nombre con que queda la reserva en el panel y en la consulta. */
    public const PACKAGE_NAME = 'Canje de vale';

    /** Largo máximo del código. */
    public const MAX_LENGTH = 40;

    /** Formato aceptado: letras, números, guiones y espacios (3 a 40). */
    public const PATTERN = '/^[A-Za-z0-9][A-Za-z0-9 \-]{1,38}[A-Za-z0-9]$/';

    /** Código como lo guarda el estudio: mayúsculas y espacios simples ("ak 2026-15" → "AK 2026-15"). */
    public static function normalize(string $code): string
    {
        return strtoupper((string) preg_replace('/\s+/', ' ', trim($code)));
    }
}
