<?php

/**
 * Datos de una solicitud de reserva (/reservar-sesion). Solicitar ≠ confirmar.
 * Campos iguales al formulario del sitio actual (SISTEMA-ACTUAL-V4 §10.1):
 * servicio, paquete opcional, hora, invitados, lugar e idea.
 *
 * Traslado de `reservationRequestSchema`.
 */

namespace App\Http\Requests\Web;

class ReservationRequestForm extends PublicFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'serviceId' => ['required', 'string', 'max:64'],
            'packageId' => ['nullable', 'string', 'max:64'],
            'eventDate' => ['required', $this->calendarDate()],
            'startTime' => ['nullable', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'acceptsTerms' => ['accepted'],
        ] + $this->contactRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'serviceId.required' => 'Elige un servicio',
            'eventDate.required' => 'Elige un día disponible en el calendario',
            'startTime.regex' => 'Elige una hora',
            'acceptsTerms.accepted' => 'Debes aceptar las condiciones para enviar',
        ] + parent::messages();
    }
}
