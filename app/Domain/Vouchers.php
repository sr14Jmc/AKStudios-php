<?php

/**
 * Canje de vale al reservar: en vez de un paquete, el cliente elige
 * "Canjear vale" y escribe el código de su vale (regalo, sorteo, campaña…).
 * La web lo comprueba contra la lista de vales del panel (Catálogo → Vales):
 * que exista, esté activo, no haya vencido, le queden usos y sea del
 * servicio elegido. Una reserva cancelada devuelve el uso.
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

    /** Máximo de vales por lote al generarlos. */
    public const MAX_BATCH = 200;

    /** Código como lo guarda el estudio: mayúsculas y espacios simples ("ak 2026-15" → "AK 2026-15"). */
    public static function normalize(string $code): string
    {
        return strtoupper((string) preg_replace('/\s+/', ' ', trim($code)));
    }

    /**
     * Todo vale del estudio empieza con "AK": si no lo trae, se le agrega
     * ("navidad26" → "AK-NAVIDAD26"; "ak-x1" queda "AK-X1").
     */
    public static function withPrefix(string $code): string
    {
        $code = self::normalize($code);

        return $code === '' || str_starts_with($code, 'AK') ? $code : 'AK-'.$code;
    }

    /** ¿Tiene la forma de un código Cliente AK (AK-2026-001)? Esos no pueden ser vales. */
    public static function looksLikeClientCode(string $code): bool
    {
        return (bool) preg_match('/^AK-\d{4}-\d{3,}$/', self::normalize($code));
    }

    /**
     * Por qué un vale no se puede canjear (null = sí se puede).
     *
     * @param  array{active: bool, expiresOn: ?string, maxUses: int, serviceId: ?string, serviceName: ?string}|null  $voucher
     * @param  int  $used  usos ya hechos (reservas no canceladas con el código)
     * @param  string  $today  "YYYY-MM-DD" en Lima
     * @param  string  $serviceId  servicio que eligió el cliente
     */
    public static function problem(?array $voucher, int $used, string $today, string $serviceId): ?string
    {
        return match (true) {
            $voucher === null => 'Ese código de vale no existe. Revísalo o escríbenos por WhatsApp.',
            ! $voucher['active'] => 'Ese vale ya no está activo. Escríbenos por WhatsApp.',
            $voucher['expiresOn'] !== null && $voucher['expiresOn'] < $today => 'Ese vale venció el '.CalendarDate::format($voucher['expiresOn']).'.',
            $used >= $voucher['maxUses'] => 'Ese vale ya fue canjeado.',
            $voucher['serviceId'] !== null && $voucher['serviceId'] !== $serviceId => 'Ese vale es para '.($voucher['serviceName'] ?? 'otro servicio').'. Elige ese servicio.',
            default => null,
        };
    }

    /** Estado para la lista del panel. */
    public static function status(bool $active, ?string $expiresOn, int $used, int $maxUses, string $today): string
    {
        return match (true) {
            ! $active => 'Desactivado',
            $used >= $maxUses => $maxUses === 1 ? 'Canjeado' : 'Agotado',
            $expiresOn !== null && $expiresOn < $today => 'Vencido',
            default => 'Disponible',
        };
    }

    /** Código nuevo sugerido: "AK-" + 6 letras/números sin los que se confunden (0/O, 1/I/L). */
    public static function suggestCode(): string
    {
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'AK-'.$code;
    }
}
