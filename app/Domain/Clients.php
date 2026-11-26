<?php

/**
 * Reglas del directorio de clientes (SPEC cap. 9):
 * - Búsqueda flexible por una palabra del nombre, nombre completo, DNI
 *   parcial, WhatsApp o correo, sin importar mayúsculas ni tildes (9.3).
 * - Clave de teléfono: últimos 9 dígitos ("+51 953 119 385" = "953119385").
 * - Segmentos: nuevo, recurrente, frecuente e inactivo (9.2).
 * Nunca se fusionan personas automáticamente (9.4): el teléfono solo propone.
 *
 * Traslado de `codigo/packages/core/src/clients.ts`.
 */

namespace App\Domain;

final class Clients
{
    public const SEGMENT_LABELS = [
        'nuevo' => 'Nuevo',
        'recurrente' => 'Recurrente',
        'frecuente' => 'Frecuente',
        'inactivo' => 'Inactivo',
    ];

    /** Días sin actividad tras los que un cliente se considera inactivo. */
    public const INACTIVE_AFTER_DAYS = 365;

    /** Letras con tilde → sin tilde (sin depender de la extensión intl). */
    private const ACCENTS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ];

    /** Minúsculas, sin tildes y espacios simples: "  José  PÉREZ" → "jose perez". */
    public static function normalizeText(string $text): string
    {
        $text = strtr(mb_strtolower($text, 'UTF-8'), self::ACCENTS);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Clave para comparar teléfonos: últimos 9 dígitos ("" si no hay). */
    public static function phoneKey(string $phone): string
    {
        return substr(preg_replace('/\D/', '', $phone), -9);
    }

    /**
     * true si todas las palabras de la búsqueda aparecen en algún campo. Los
     * números se comparan también sin espacios ni guiones: "953 119" encuentra
     * "+51 953-119-385" y "4567" encuentra el DNI "71234567".
     *
     * @param  array<int, string|null>  $fields
     */
    public static function matchesSearch(array $fields, string $query): bool
    {
        $tokens = array_values(array_filter(explode(' ', self::normalizeText($query))));
        if ($tokens === []) {
            return true;
        }
        $joined = implode(' ', array_filter($fields));
        $text = self::normalizeText($joined);
        $digits = preg_replace('/\D/', '', $joined);
        $queryDigits = preg_replace('/\D/', '', $query);

        // Un número escrito con espacios ("953 119") se busca como un solo bloque.
        if (strlen($queryDigits) >= 3 && preg_match('/^[\d\s+()-]+$/', trim($query))) {
            return str_contains($digits, $queryDigits);
        }

        foreach ($tokens as $t) {
            if (! str_contains($text, $t) && ! (ctype_digit($t) && str_contains($digits, $t))) {
                return false;
            }
        }

        return true;
    }

    /**
     * Segmento: inactivo (más de un año sin actividad), frecuente (3+ reservas
     * no canceladas), recurrente (2) o nuevo (0 o 1).
     */
    public static function segment(int $reservations, ?string $lastActivity, string $today): string
    {
        if ($lastActivity !== null && CalendarDate::compare($lastActivity, CalendarDate::addDays($today, -self::INACTIVE_AFTER_DAYS)) < 0) {
            return 'inactivo';
        }

        return match (true) {
            $reservations >= 3 => 'frecuente',
            $reservations === 2 => 'recurrente',
            default => 'nuevo',
        };
    }
}
