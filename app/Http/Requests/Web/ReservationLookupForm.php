<?php

/**
 * "Consulta tu reserva": código AK-AAMMDD-NNN + WhatsApp con el que se
 * reservó. El código se acepta en minúsculas y con espacios alrededor.
 *
 * Traslado de `reservationLookupSchema`.
 */

namespace App\Http\Requests\Web;

class ReservationLookupForm extends PublicFormRequest
{
    /** Normaliza el código antes de validarlo. */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'regex:/^AK-\d{6}-\d{3}$/'],
            // WhatsApp completo o solo sus últimos 4 dígitos (como en Mi Espacio AK).
            'phone' => ['required', 'string', 'regex:/^(\d{4}|\+?[0-9\s-]{7,20})$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'code.required' => 'El código tiene la forma AK-261030-001',
            'code.regex' => 'El código tiene la forma AK-261030-001',
            'phone.required' => 'Escribe tu WhatsApp o sus últimos 4 dígitos',
            'phone.regex' => 'Escribe tu WhatsApp o sus últimos 4 dígitos',
        ];
    }
}
