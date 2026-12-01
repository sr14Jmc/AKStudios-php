<?php

/**
 * Textos de la web (Panel → Textos de la web): portada, secciones del inicio
 * (orden, visibilidad y títulos), Nuestra historia, pasos de "Cómo
 * trabajamos", preguntas frecuentes y encabezados de las páginas internas.
 * El formulario los envía juntos como JSON en el campo `payload`.
 *
 * Traslado de `pageContentInputSchema`.
 */

namespace App\Http\Requests\Panel;

class PagesForm extends PanelFormRequest
{
    /** Secciones del inicio (cada una debe aparecer una vez). */
    public const HOME_SECTIONS = ['hero', 'ticker', 'promotions', 'services', 'portfolio', 'story', 'packages', 'process', 'testimonials', 'news', 'faq', 'cta'];

    /** Páginas internas con encabezado editable. */
    public const WEB_PAGES = ['servicios', 'portafolio', 'paquetes', 'cotizar', 'reservar', 'contacto', 'historia', 'actualidad'];

    /** Abre el JSON del formulario. */
    protected function prepareForValidation(): void
    {
        $data = json_decode((string) $this->input('payload', ''), true);
        $this->merge(is_array($data) ? $data : []);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $opt = fn (int $max) => ['nullable', 'string', "max:{$max}"];
        $req = fn (int $min, int $max) => ['required', 'string', "min:{$min}", "max:{$max}"];
        $link = function (string $a, mixed $v, \Closure $fail) {
            if (is_string($v) && ! str_starts_with($v, '/') && ! preg_match('#^https?://#', $v)) {
                $fail('Usa una ruta de la web (/reservar-sesion) o una URL');
            }
        };
        $rules = [
            'hero' => ['required', 'array'],
            'hero.eyebrow' => $opt(60),
            'hero.title' => $req(5, 90),
            'hero.highlight' => [...$opt(40), function (string $a, mixed $v, \Closure $fail) {
                if (is_string($v) && $v !== '' && ! str_contains((string) $this->input('hero.title'), $v)) {
                    $fail('Debe ser una parte del título, escrita igual');
                }
            }],
            'hero.subtitle' => $req(10, 260),
            'hero.primaryCta.label' => $req(2, 40),
            'hero.primaryCta.href' => [...$req(1, 300), $link],
            'hero.secondaryCta.label' => $req(2, 40),
            'hero.secondaryCta.href' => [...$req(1, 300), $link],
            'home' => ['required', 'array', 'size:'.count(self::HOME_SECTIONS), function (string $a, mixed $v, \Closure $fail) {
                $ids = array_column((array) $v, 'id');
                if (count(array_unique($ids)) !== count($ids) || array_diff(self::HOME_SECTIONS, $ids)) {
                    $fail('Cada sección debe aparecer una vez');
                }
            }],
            'home.*.id' => ['required', 'in:'.implode(',', self::HOME_SECTIONS)],
            'home.*.enabled' => ['required', 'boolean'],
            'home.*.eyebrow' => $opt(40),
            'home.*.title' => $opt(90),
            'home.*.description' => $opt(240),
            'story.eyebrow' => $opt(40),
            'story.title' => $req(3, 60),
            'story.highlight' => $opt(60),
            'story.intro' => $req(10, 400),
            'story.pillars' => ['required', 'array', 'min:1', 'max:3'],
            'story.pillars.*.title' => $req(2, 40),
            'story.pillars.*.text' => $req(10, 800),
            'story.badge.title' => $opt(12),
            'story.badge.text' => $opt(60),
            'story.quote' => $opt(200),
            'process' => ['required', 'array', 'min:2', 'max:6'],
            'process.*.title' => $req(2, 40),
            'process.*.text' => $req(5, 200),
            'faqs' => ['present', 'array', 'max:20'],
            'faqs.*.q' => $req(5, 140),
            'faqs.*.a' => $req(5, 800),
        ];
        foreach (self::WEB_PAGES as $id) {
            $rules["pages.{$id}.eyebrow"] = $opt(40);
            $rules["pages.{$id}.title"] = $req(3, 90);
            $rules["pages.{$id}.description"] = $opt(240);
            $rules["pages.{$id}.seo"] = $req(20, 160);
            $rules["pages.{$id}.closingTitle"] = $opt(80);
            $rules["pages.{$id}.closingText"] = $opt(200);
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'hero.title.*' => 'Escribe el título principal',
            'hero.subtitle.*' => 'Escribe el texto de bienvenida (10 a 260 caracteres)',
            'hero.*.label.*' => 'Escribe el texto del botón',
            'hero.*.href.required' => 'Indica a dónde lleva el botón',
            'story.title.*' => 'Escribe el título',
            'story.intro.*' => 'Escribe la introducción',
            'story.pillars.*.title.*' => 'Escribe el título',
            'story.pillars.*.text.*' => 'Escribe el texto',
            'process.min' => 'Deja al menos 2 pasos',
            'process.max' => 'Máximo 6 pasos',
            'process.*.title.*' => 'Escribe el paso',
            'process.*.text.*' => 'Explica el paso',
            'faqs.max' => 'Máximo 20 preguntas',
            'faqs.*.q.*' => 'Escribe la pregunta',
            'faqs.*.a.*' => 'Escribe la respuesta',
            'pages.*.title.*' => 'Escribe el título',
            'pages.*.seo.required' => 'Escribe una descripción de al menos 20 caracteres',
            'pages.*.seo.min' => 'Escribe una descripción de al menos 20 caracteres',
            'pages.*.seo.max' => 'Máximo 160 caracteres (Google corta el resto)',
            '*.max' => 'Máximo :max caracteres',
            '*.*.max' => 'Máximo :max caracteres',
            '*.*.*.max' => 'Máximo :max caracteres',
        ];
    }

    /** @return array<string, mixed> Textos completos, recortados y en el orden esperado. */
    public function payload(): array
    {
        $v = $this->validated();
        $t = fn ($value) => trim((string) ($value ?? ''));
        $link = fn ($l) => ['label' => $t($l['label']), 'href' => $t($l['href'])];
        $pages = [];
        foreach (self::WEB_PAGES as $id) {
            $p = $v['pages'][$id];
            $pages[$id] = ['eyebrow' => $t($p['eyebrow'] ?? ''), 'title' => $t($p['title']), 'description' => $t($p['description'] ?? ''),
                'seo' => $t($p['seo']), 'closingTitle' => $t($p['closingTitle'] ?? ''), 'closingText' => $t($p['closingText'] ?? '')];
        }

        return [
            'pages' => $pages,
            'hero' => [
                'eyebrow' => $t($v['hero']['eyebrow'] ?? ''), 'title' => $t($v['hero']['title']), 'highlight' => $t($v['hero']['highlight'] ?? ''),
                'subtitle' => $t($v['hero']['subtitle']), 'primaryCta' => $link($v['hero']['primaryCta']), 'secondaryCta' => $link($v['hero']['secondaryCta']),
            ],
            'home' => array_map(fn ($s) => ['id' => $s['id'], 'enabled' => (bool) $s['enabled'], 'eyebrow' => $t($s['eyebrow'] ?? ''),
                'title' => $t($s['title'] ?? ''), 'description' => $t($s['description'] ?? '')], array_values($v['home'])),
            'story' => [
                'eyebrow' => $t($v['story']['eyebrow'] ?? ''), 'title' => $t($v['story']['title']), 'highlight' => $t($v['story']['highlight'] ?? ''),
                'intro' => $t($v['story']['intro']),
                'pillars' => array_map(fn ($p) => ['title' => $t($p['title']), 'text' => $t($p['text'])], array_values($v['story']['pillars'])),
                'badge' => ['title' => $t($v['story']['badge']['title'] ?? ''), 'text' => $t($v['story']['badge']['text'] ?? '')],
                'quote' => $t($v['story']['quote'] ?? ''),
            ],
            'process' => array_map(fn ($s) => ['title' => $t($s['title']), 'text' => $t($s['text'])], array_values($v['process'])),
            'faqs' => array_map(fn ($f) => ['q' => $t($f['q']), 'a' => $t($f['a'])], array_values($v['faqs'] ?? [])),
        ];
    }
}
