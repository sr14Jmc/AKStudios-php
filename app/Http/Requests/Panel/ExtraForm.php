<?php

/** Extra creado o editado en el panel. Traslado de `extraInputSchema`. */

namespace App\Http\Requests\Panel;

class ExtraForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'price' => ['required', $this->soles()],
            'unit' => ['required', 'string', 'max:30'],
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['name.*' => 'Escribe el nombre (2 a 80 caracteres)', 'price.required' => 'Escribe el precio', 'unit.*' => 'Indica la unidad (c/u, por hora…)', 'sortOrder.*' => 'Un número de 0 a 999'];
    }

    /** @return array{name: string, unitPriceCents: int, unit: string, allowsQuantity: bool, active: bool, sortOrder: int} */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'name' => trim($v['name']),
            'unitPriceCents' => $this->cents($v['price']),
            'unit' => trim($v['unit']),
            'allowsQuantity' => $this->boolean('allowsQuantity'),
            'active' => $this->boolean('active'),
            'sortOrder' => (int) ($v['sortOrder'] ?? 0),
        ];
    }
}
