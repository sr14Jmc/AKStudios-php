<?php

/**
 * Galerías privadas y selección de fotografías (SPEC cap. 16 a 18).
 *
 * Ciclo de una galería:
 *   borrador   → el estudio sube las fotos de prueba (el cliente aún no la ve)
 *   abierta    → el cliente elige sus fotos con su enlace y su clave
 *   enviada    → envió su selección definitiva: queda bloqueada
 *   en_edicion → el estudio edita lo elegido
 *   lista      → fotos finales y enlace de entrega disponibles
 *   cerrada    → archivada (el cliente ya no entra)
 * Solo el estudio reabre una selección enviada, con motivo.
 *
 * Traslado de `codigo/packages/core/src/galleries.ts`.
 */

namespace App\Domain;

final class Galleries
{
    public const STATUS_LABELS = [
        'borrador' => 'Borrador',
        'abierta' => 'Selección abierta',
        'enviada' => 'Selección recibida',
        'en_edicion' => 'En edición',
        'lista' => 'Lista para entregar',
        'cerrada' => 'Cerrada',
    ];

    /**
     * Cambios que puede hacer el estudio. "enviada" no es destino: solo la
     * envía el cliente. Volver a "abierta" desde "enviada" o "en_edicion" es
     * una reapertura y exige motivo.
     */
    public const TRANSITIONS = [
        'borrador' => ['abierta', 'cerrada'],
        'abierta' => ['borrador', 'en_edicion', 'cerrada'],
        'enviada' => ['abierta', 'en_edicion', 'cerrada'],
        'en_edicion' => ['abierta', 'lista', 'cerrada'],
        'lista' => ['en_edicion', 'cerrada'],
        'cerrada' => ['borrador'],
    ];

    /** true si el estudio puede pasar la galería de `from` a `to`. */
    public static function canChange(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** true si el cambio reabre una selección ya enviada (pide motivo). */
    public static function isReopening(string $from, string $to): bool
    {
        return $to === 'abierta' && ($from === 'enviada' || $from === 'en_edicion');
    }

    /** El cliente entra salvo en borrador o cerrada. */
    public static function clientCanView(string $status): bool
    {
        return $status !== 'borrador' && $status !== 'cerrada';
    }

    /** El cliente marca y desmarca solo con la selección abierta. */
    public static function clientCanPick(string $status): bool
    {
        return $status === 'abierta';
    }

    /** ¿Puede marcar una más? `limit` 0 = sin límite. */
    public static function canPickMore(int $picked, int $limit): bool
    {
        return $limit <= 0 || $picked < $limit;
    }

    /** Error al enviar la selección definitiva, o null si se puede enviar. */
    public static function selectionError(int $picked, int $limit): ?string
    {
        if ($picked === 0) {
            return 'Elige al menos una foto antes de enviar tu selección.';
        }
        if ($limit > 0 && $picked > $limit) {
            return "Tu paquete incluye {$limit} fotos: quita ".($picked - $limit).' antes de enviar.';
        }

        return null;
    }

    /** La clave tiene 6 dígitos. */
    public static function isValidPin(string $pin): bool
    {
        return (bool) preg_match('/^\d{6}$/', $pin);
    }

    /** Mensaje de WhatsApp para enviar la galería al cliente. */
    public static function galleryMessage(string $firstName, string $title, string $url, string $pin, int $limit): string
    {
        return implode("\n", [
            "Hola {$firstName}, ya están listas las fotos de prueba de {$title}. 📸",
            '',
            "Entra aquí: {$url}",
            "Clave: {$pin}",
            '',
            $limit > 0 ? "Elige tus {$limit} fotos favoritas y presiona «Enviar mi selección»." : 'Elige tus fotos favoritas y presiona «Enviar mi selección».',
        ]);
    }

    /** Mensaje de WhatsApp para avisar que las fotos finales están listas. */
    public static function deliveryMessage(string $firstName, string $title, string $url, string $pin): string
    {
        return implode("\n", [
            "Hola {$firstName}, ¡tus fotos finales de {$title} están listas! ✨",
            '',
            "Descárgalas aquí: {$url}",
            "Clave: {$pin}",
        ]);
    }
}
