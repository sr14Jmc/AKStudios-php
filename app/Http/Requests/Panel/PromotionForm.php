<?php

/** Promoción creada o editada en el panel. Traslado de `promotionInputSchema`. */

namespace App\Http\Requests\Panel;

use Illuminate\Validation\Rule;

class PromotionForm extends PanelFormRequest
{
    /** Estados posibles (la web muestra solo las publicadas y vigentes). */
    public const STATUSES = [
        'borrador' => 'Borrador — aún no se muestra',
        'publicada' => 'Publicada — se muestra mientras esté vigente',
        'pausada' => 'Pausada — oculta temporalmente',
        'finalizada' => 'Finalizada — archivada',
    ];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['nullable', 'string', 'max:400'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
            'startsOn' => ['required', $this->calendarDate()],
            'endsOn' => ['required', $this->calendarDate(), function (string $a, mixed $value, \Closure $fail) {
                if (is_string($value) && is_string($this->input('startsOn')) && $value < $this->input('startsOn')) {
                    $fail('La fecha final debe ser igual o posterior al inicio');
                }
            }],
            'price' => ['nullable', $this->soles()],
            'regularPrice' => ['nullable', $this->soles()],
            'ctaLabel' => ['required', 'string', 'min:2', 'max:40'],
            'ctaHref' => ['required', 'string', 'max:300', $this->link()],
            'image' => $this->image(),
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.*' => 'Escribe el título (2 a 80 caracteres)',
            'description.max' => 'Máximo 400 caracteres',
            'status.*' => 'Estado no válido',
            'startsOn.required' => 'Elige la fecha de inicio',
            'endsOn.required' => 'Elige la fecha final',
            'ctaLabel.*' => 'Escribe el texto del botón',
            'ctaHref.required' => 'Indica a dónde lleva el botón',
            'sortOrder.*' => 'Un número de 0 a 999',
        ];
    }

    /** Regla: ruta de la web ("/reservar-sesion") o URL completa. */
    protected function link(): \Closure
    {
        return function (string $a, mixed $value, \Closure $fail) {
            if (is_string($value) && ! str_starts_with($value, '/') && ! preg_match('#^https?://#', $value)) {
                $fail('Usa una ruta de la web (/reservar-sesion) o una URL');
            }
        };
    }

    /** @return array<string, mixed> Datos para ContentService::savePromotion. */
    public function payload(): array
    {
        $v = $this->validated();
        $price = $this->text($v['price'] ?? null);
        $regular = $this->text($v['regularPrice'] ?? null);

        return [
            'title' => trim($v['title']),
            'description' => trim((string) ($v['description'] ?? '')),
            'status' => $v['status'],
            'startsOn' => $v['startsOn'],
            'endsOn' => $v['endsOn'],
            'datesConfirmed' => $this->boolean('datesConfirmed'),
            'priceCents' => $price === null ? null : $this->cents($price),
            'regularPriceCents' => $regular === null ? null : $this->cents($regular),
            'ctaLabel' => trim($v['ctaLabel']),
            'ctaHref' => trim($v['ctaHref']),
            'image' => $this->text($v['image'] ?? null),
            'sortOrder' => (int) ($v['sortOrder'] ?? 0),
        ];
    }
}
