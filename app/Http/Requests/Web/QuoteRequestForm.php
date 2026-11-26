<?php

/**
 * Datos de una solicitud de cotización (/cotizar). `packageId` puede ser
 * "personalizado" para pedir una propuesta a medida (la opción "Otros" del
 * sistema V4). No incluye precios: el precio lo calcula siempre el servidor.
 *
 * Traslado de `quoteRequestSchema`.
 */

namespace App\Http\Requests\Web;

class QuoteRequestForm extends PublicFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'packageId' => ['required', 'string', 'max:64'],
            'categoryId' => ['nullable', 'string', 'max:64'],
            'extras' => ['nullable', 'array', 'max:50'],
            'extras.*.extraId' => ['required', 'string', 'max:64'],
            'extras.*.quantity' => ['required', 'integer', 'min:1', 'max:500'],
            'eventDate' => ['required', $this->calendarDate()],
            'eventType' => ['required', 'string', 'min:2', 'max:80'],
        ] + $this->contactRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'packageId.required' => 'Elige un paquete',
            'eventType.required' => 'Cuéntanos qué tipo de evento es',
            'eventType.min' => 'Cuéntanos qué tipo de evento es',
            'eventType.max' => 'Máximo 80 caracteres',
            'extras.*.quantity.*' => 'Revisa la cantidad de los extras (1 a 500)',
            'extras.*' => 'Revisa los extras elegidos',
        ] + parent::messages();
    }
}
