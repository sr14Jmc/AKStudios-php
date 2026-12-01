<?php

/**
 * Ajustes del estudio guardados por clave en `studio_settings`:
 * - "site": datos y redes (nombre, lemas, WhatsApp, correo, redes);
 * - "pages": textos de la web (portada, secciones, historia, proceso, FAQ,
 *   encabezados de páginas internas);
 * - "availability": reglas del calendario.
 * Lo que no se haya guardado sale de los valores iniciales
 * (`database/data/*.json`, exportados de la versión React), así la web
 * nunca queda sin textos.
 *
 * Traslado de `site.service.ts`, `pages.service.ts` y `mergePageContent`.
 */

namespace App\Services;

use App\Domain\Availability;
use App\Domain\Contact;
use App\Models\StudioSetting;

class SettingsService
{
    /** Valor guardado de una clave, o null. */
    public function raw(string $key): ?array
    {
        return StudioSetting::query()->find($key)?->value;
    }

    /** Guarda el valor de una clave (crea o reemplaza). */
    public function put(string $key, array $value, ?string $userId = null): void
    {
        StudioSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId, 'updated_at' => now()]);
    }

    /** Valores iniciales de un archivo de `database/data`. */
    public static function defaults(string $file): array
    {
        static $cache = [];

        return $cache[$file] ??= json_decode(file_get_contents(database_path("data/{$file}.json")), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Datos y redes del estudio. Cada teléfono trae su número para WhatsApp
     * (`e164`), calculado aquí.
     */
    public function site(): array
    {
        $defaults = self::defaults('site');
        $saved = $this->raw('site') ?? [];
        $site = array_merge($defaults, $saved);
        $site['socials'] = array_merge($defaults['socials'], $saved['socials'] ?? []);
        $site['phones'] = array_map(fn ($p) => $p + ['e164' => Contact::toWhatsappNumber($p['display'])], $site['phones']);

        return $site;
    }

    /** Guarda los datos del estudio (el número de WhatsApp se recalcula al leer). */
    public function saveSite(array $input, ?string $userId): array
    {
        $input['phones'] = array_map(fn ($p) => ['label' => $p['label'], 'display' => $p['display'], 'e164' => Contact::toWhatsappNumber($p['display'])], $input['phones']);
        $this->put('site', $input, $userId);

        return $this->site();
    }

    /** Reglas del calendario (guardadas + por defecto). */
    public function availabilityRules(): array
    {
        return Availability::rules($this->raw('availability'));
    }

    /** Textos de la web: lo guardado completado con los textos iniciales. */
    public function pages(): array
    {
        return self::mergePages($this->raw('pages'));
    }

    /**
     * Une lo guardado con los textos iniciales: completa lo que falte y deja
     * las secciones del inicio con todas las conocidas, una vez cada una, en
     * el orden guardado (las nuevas se agregan al final).
     */
    public static function mergePages(?array $saved): array
    {
        $d = self::defaults('pages');
        if ($saved === null) {
            return $d;
        }

        $known = array_column($d['home'], null, 'id');
        $home = [];
        foreach ($saved['home'] ?? [] as $s) {
            if (isset($known[$s['id']]) && ! isset($home[$s['id']])) {
                $home[$s['id']] = array_merge($known[$s['id']], $s);
            }
        }
        // Secciones nuevas (que la web guardada aún no conoce): se insertan
        // después de la que las precede en el orden inicial, no al final.
        $previous = null;
        foreach ($known as $id => $s) {
            if (! isset($home[$id])) {
                $at = $previous !== null ? array_search($previous, array_keys($home), true) : false;
                $home = $at === false
                    ? [$id => $s] + $home
                    : array_slice($home, 0, $at + 1, true) + [$id => $s] + array_slice($home, $at + 1, null, true);
            }
            $previous = $id;
        }

        $pages = [];
        foreach ($d['pages'] as $id => $texts) {
            $pages[$id] = array_merge($texts, $saved['pages'][$id] ?? []);
        }

        return [
            'pages' => $pages,
            'hero' => array_merge($d['hero'], $saved['hero'] ?? []),
            'home' => array_values($home),
            'story' => array_merge($d['story'], $saved['story'] ?? []),
            'process' => ! empty($saved['process']) ? $saved['process'] : $d['process'],
            'faqs' => $saved['faqs'] ?? $d['faqs'],
        ];
    }
}
