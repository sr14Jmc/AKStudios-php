<?php

/**
 * Datos y redes del estudio: WhatsApp (1 a 4), correo, ciudad, redes,
 * nombre, lemas y descripción. El número para WhatsApp se calcula solo.
 *
 * Traslado de `siteSettingsInputSchema`.
 */

namespace App\Http\Requests\Panel;

class SiteForm extends PanelFormRequest
{
    /** Redes sociales del formulario. */
    public const SOCIALS = [
        'instagram' => ['Instagram', 'https://instagram.com/jhamilmc_studios'],
        'facebook' => ['Facebook', 'https://facebook.com/…'],
        'tiktok' => ['TikTok', 'https://tiktok.com/@…'],
        'youtube' => ['YouTube', 'https://youtube.com/@…'],
    ];

    /** Quita las filas de teléfono totalmente vacías. */
    protected function prepareForValidation(): void
    {
        $phones = array_values(array_filter((array) $this->input('phones', []), fn ($p) => trim((string) ($p['label'] ?? '')) !== '' || trim((string) ($p['display'] ?? '')) !== ''));
        $this->merge(['phones' => $phones]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:80'],
            'motto' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:300'],
            'city' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:191'],
            'phones' => ['required', 'array', 'min:1', 'max:4'],
            'phones.*.label' => ['required', 'string', 'max:40'],
            'phones.*.display' => ['required', 'string', 'regex:/^\+?[0-9\s-]{7,20}$/'],
        ];
        foreach (array_keys(self::SOCIALS) as $key) {
            $rules["socials.{$key}"] = ['nullable', 'url', 'max:300'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Escribe el nombre del estudio',
            'email.email' => 'Correo no válido',
            'phones.required' => 'Agrega al menos un WhatsApp',
            'phones.min' => 'Agrega al menos un WhatsApp',
            'phones.max' => 'Máximo 4 números',
            'phones.*.label.*' => 'Escribe para qué es el número',
            'phones.*.display.*' => 'Número no válido',
            'socials.*.url' => 'URL no válida (empieza con https://)',
            '*.max' => 'Máximo :max caracteres',
        ];
    }

    /** @return array<string, mixed> Datos para ContentService::saveSite. */
    public function payload(): array
    {
        $v = $this->validated();
        $socials = [];
        foreach (array_keys(self::SOCIALS) as $key) {
            $socials[$key] = trim((string) ($v['socials'][$key] ?? ''));
        }

        return [
            'name' => trim($v['name']),
            'tagline' => trim((string) ($v['tagline'] ?? '')),
            'motto' => trim((string) ($v['motto'] ?? '')),
            'description' => trim((string) ($v['description'] ?? '')),
            'city' => trim((string) ($v['city'] ?? '')),
            'email' => trim((string) ($v['email'] ?? '')),
            'phones' => array_map(fn ($p) => ['label' => trim($p['label']), 'display' => trim($p['display'])], $v['phones']),
            'socials' => $socials,
        ];
    }
}
