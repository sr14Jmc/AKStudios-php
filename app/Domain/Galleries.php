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
 * Al abrirla, el cliente tiene SELECTION_DAYS (3) días para elegir; si no
 * envía nada, se cierra sola. Al enviar, las fotos que no eligió se borran
 * del servidor y de la base: solo quedan las elegidas (livianas, con marca).
 * Las fotos finales se entregan con un enlace (OneDrive).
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

    /** Días que tiene el cliente para elegir desde que se abre la galería. */
    public const SELECTION_DAYS = 3;

    /**
     * Días que esperan las fotos de una galería cerrada sin selección (a mano
     * o por plazo vencido) antes de borrarse, por si se reactiva.
     */
    public const PROOF_KEEP_DAYS = 7;

    /** Rango más largo que se acepta al escribir "30-80". */
    public const MAX_RANGE = 500;

    /** Máximo de fotos en una lista escrita. */
    public const MAX_WRITTEN_ITEMS = 3000;

    /**
     * Lista de fotos que el cliente escribió (galería con enlace externo):
     * "12, 15, 30-33, IMG_2045" → ["12", "15", "30", "31", "32", "33", "IMG_2045"].
     * - separa por comas, punto y coma, espacios o saltos de línea;
     * - "30-33", "30 a 33" o "30 al 33" es un rango;
     * - "0012", "N°12" y "#12" cuentan como "12"; sin repetidos;
     * - lo que no tiene ningún número ("y", "foto", "las") se ignora.
     *
     * @return list<string>
     */
    public static function parseSelection(?string $text): array
    {
        $text = (string) preg_replace('/(\d)\s*(?:-|–|—|\bal?\b|\bhasta\b)\s*(\d)/iu', '$1-$2', (string) $text);
        $tokens = preg_split('/[\s,;\/]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $items = [];
        foreach ($tokens as $token) {
            $token = trim($token, " .:'\"()[]{}");
            if (! preg_match('/\d/', $token)) {
                continue;
            }
            if (preg_match('/^(?:n[°º.o]?|nro\.?|#)?(\d+)$/iu', $token, $m)) {
                $items[(string) (int) $m[1]] = true;
            } elseif (preg_match('/^(\d+)-(\d+)$/', $token, $m) && (int) $m[2] >= (int) $m[1] && (int) $m[2] - (int) $m[1] <= self::MAX_RANGE) {
                for ($i = (int) $m[1]; $i <= (int) $m[2]; $i++) {
                    $items[(string) $i] = true;
                }
            } else {
                $items[mb_substr($token, 0, 80)] = true;
            }
            if (count($items) >= self::MAX_WRITTEN_ITEMS) {
                break;
            }
        }

        return array_map('strval', array_slice(array_keys($items), 0, self::MAX_WRITTEN_ITEMS));
    }

    /** La clave tiene 6 dígitos. */
    public static function isValidPin(string $pin): bool
    {
        return (bool) preg_match('/^\d{6}$/', $pin);
    }

    /** Mensaje de WhatsApp para enviar la galería al cliente (con su plazo, si ya está abierta). */
    public static function galleryMessage(string $firstName, string $title, string $url, string $pin, int $limit, ?string $deadline = null): string
    {
        return implode("\n", [
            "Hola {$firstName}, ya están listas las fotos de prueba de {$title}. 📸",
            '',
            "Entra aquí: {$url}",
            "Clave: {$pin}",
            '',
            $limit > 0 ? "Elige tus {$limit} fotos favoritas y presiona «Enviar mi selección»." : 'Elige tus fotos favoritas y presiona «Enviar mi selección».',
            ...($deadline ? ["⏳ Tienes hasta el {$deadline} para elegir; después la galería se cierra."] : []),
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
