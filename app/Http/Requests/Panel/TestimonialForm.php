<?php

/** Testimonio creado o editado en el panel. Traslado de `testimonialInputSchema`. */

namespace App\Http\Requests\Panel;

class TestimonialForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'event' => ['required', 'string', 'min:2', 'max:60'],
            'quote' => ['required', 'string', 'min:10', 'max:500'],
            'image' => $this->image(),
            'sortOrder' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Escribe el nombre o las iniciales',
            'event.*' => 'Indica el tipo de evento o sesión',
            'quote.*' => 'Escribe el testimonio (10 a 500 caracteres)',
            'sortOrder.*' => 'Un número de 0 a 999',
        ];
    }

    /** @return array<string, mixed> Datos para ContentService::saveTestimonial. */
    public function payload(): array
    {
        $v = $this->validated();

        return [
            'name' => trim($v['name']),
            'event' => trim($v['event']),
            'quote' => trim($v['quote']),
            'image' => $this->text($v['image'] ?? null),
            'active' => $this->boolean('active'),
            'sortOrder' => (int) ($v['sortOrder'] ?? 0),
        ];
    }
}
