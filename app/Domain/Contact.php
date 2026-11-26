<?php

/**
 * Números de contacto: el estudio los escribe como los lee una persona
 * ("+51 953 119 385" o "953 119 385") y WhatsApp necesita solo dígitos con
 * código de país ("51953119385").
 *
 * Traslado de `codigo/packages/core/src/contact.ts`.
 */

namespace App\Domain;

final class Contact
{
    /** Código de país por defecto (Perú). */
    public const DEFAULT_COUNTRY_CODE = '51';

    /**
     * Teléfono escrito por una persona → número para wa.me:
     * "+51 953 119 385" y "953 119 385" → "51953119385"; con "+" se respeta
     * el código de país ("+1 305 555 0100" → "13055550100").
     */
    public static function toWhatsappNumber(string $phone, string $countryCode = self::DEFAULT_COUNTRY_CODE): string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (str_starts_with(trim($phone), '+')) {
            return $digits;
        }

        return strlen($digits) === 9 ? $countryCode.$digits : $digits;
    }

    /** Enlace de WhatsApp con el mensaje prellenado. */
    public static function whatsappUrl(string $phone, string $message): string
    {
        return 'https://wa.me/'.self::toWhatsappNumber($phone).'?text='.rawurlencode($message);
    }
}
