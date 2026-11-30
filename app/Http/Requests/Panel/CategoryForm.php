<?php

/** Servicio (categoría) creado o editado en el panel. Traslado de `categoryInputSchema`. */

namespace App\Http\Requests\Panel;

class CategoryForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'summary' => ['nullable', 'string', 'max:200'],
            'image' => $this->image(),
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.*' => 'Escribe el nombre (2 a 60 caracteres)', 'summary.max' => 'Máximo 200 caracteres', 'sortOrder.*' => 'Un número de 0 a 999'];
    }

    /** @return array{name: string, summary: string, image: ?string, active: bool, sortOrder: int} */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'name' => trim($v['name']),
            'summary' => trim((string) ($v['summary'] ?? '')),
            'image' => $this->text($v['image'] ?? null),
            'active' => $this->boolean('active'),
            'sortOrder' => (int) ($v['sortOrder'] ?? 0),
        ];
    }
}
