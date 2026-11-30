<?php

/**
 * Paquete creado o editado en el panel. Los entregables se escriben uno
 * por línea; "Destacar" pone la etiqueta (por defecto "Más elegido").
 *
 * Traslado de `packageInputSchema`.
 */

namespace App\Http\Requests\Panel;

use App\Services\CatalogService;

class PackageForm extends PanelFormRequest
{
    /** Los entregables llegan como texto de varias líneas. */
    protected function prepareForValidation(): void
    {
        $this->merge(['deliverables' => $this->lines($this->input('deliverables'))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'categoryId' => ['required', 'string', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'price' => ['required', $this->soles()],
            'regularPrice' => ['nullable', $this->soles()],
            'duration' => ['required', 'string', 'max:60'],
            'delivery' => ['required', 'string', 'max:60'],
            'deliverables' => ['array', 'max:30'],
            'deliverables.*' => ['string', 'max:120'],
            'depositPercent' => ['required', 'integer', 'min:0', 'max:100'],
            'badge' => ['nullable', 'string', 'max:40'],
            'image' => $this->image(),
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'categoryId.*' => 'Elige una categoría',
            'name.*' => 'Escribe el nombre (2 a 80 caracteres)',
            'price.required' => 'Escribe el precio',
            'duration.*' => 'Indica la duración',
            'delivery.*' => 'Indica el plazo de entrega',
            'deliverables.max' => 'Máximo 30 líneas',
            'deliverables.*.max' => 'Cada línea puede tener hasta 120 caracteres',
            'depositPercent.*' => 'Entre 0 y 100',
            'badge.max' => 'Máximo 40 caracteres',
            'sortOrder.*' => 'Un número de 0 a 999',
        ];
    }

    /** @return array<string, mixed> Datos para CatalogService::savePackage. */
    public function payload(): array
    {
        $v = $this->validated();
        $regular = $this->text($v['regularPrice'] ?? null);

        return [
            'categoryId' => $v['categoryId'],
            'name' => trim($v['name']),
            'priceCents' => $this->cents($v['price']),
            'regularPriceCents' => $regular === null ? null : $this->cents($regular),
            'duration' => trim($v['duration']),
            'delivery' => trim($v['delivery']),
            'deliverables' => $v['deliverables'] ?? [],
            'depositPercent' => (int) $v['depositPercent'],
            'badge' => $this->boolean('featured') ? ($this->text($v['badge'] ?? null) ?? CatalogService::DEFAULT_BADGE) : null,
            'image' => $this->text($v['image'] ?? null),
            'active' => $this->boolean('active'),
            'sortOrder' => (int) ($v['sortOrder'] ?? 0),
        ];
    }
}
