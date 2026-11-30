<?php

/** Trabajo del portafolio (la foto es obligatoria). Traslado de `portfolioItemInputSchema`. */

namespace App\Http\Requests\Panel;

class PortfolioForm extends PanelFormRequest
{
    /** Formas del mosaico de la web. */
    public const SHAPES = [
        'tall' => ['Vertical', 'Ocupa 2 filas', 'h-8 w-5'],
        'wide' => ['Horizontal', 'Ocupa 2 columnas', 'h-5 w-8'],
        'square' => ['Cuadrada', 'Una celda', 'size-6'],
    ];

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:80'],
            'category' => ['required', 'string', 'min:2', 'max:40'],
            // Sin portada elegida se usa la primera foto de su galería.
            'image' => ['nullable', ...array_slice($this->image(), 1)],
            'story' => ['nullable', 'string', 'max:3000'],
            'shape' => ['required', 'in:tall,wide,square'],
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'title.*' => 'Escribe un título (3 a 80 caracteres)',
            'category.*' => 'Indica el tipo de trabajo',
            'story.max' => 'Máximo 3000 caracteres',
            'shape.*' => 'Elige la forma',
            'sortOrder.*' => 'Un número de 0 a 999',
        ];
    }

    /** @return array<string, mixed> Datos para ContentService::savePortfolioItem. */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'title' => trim($v['title']),
            'category' => trim($v['category']),
            'image' => trim((string) ($v['image'] ?? '')),
            'story' => $this->text($v['story'] ?? null),
            'shape' => $v['shape'],
            'onHome' => $this->boolean('onHome'),
            'active' => $this->boolean('active'),
            'sortOrder' => (int) ($v['sortOrder'] ?? 0),
        ];
    }
}
