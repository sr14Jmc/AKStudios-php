<?php

/**
 * Datos de una solicitud de reserva (/reservar-sesion). Solicitar ≠ confirmar.
 * Campos iguales al formulario del sitio actual (SISTEMA-ACTUAL-V4 §10.1):
 * servicio, paquete opcional, hora, invitados, lugar e idea. En "Paquete"
 * también se puede elegir "Canjear vale" (con el código del vale), y se
 * puede indicar el código Cliente AK de quien lo recomendó.
 *
 * Traslado de `reservationRequestSchema`.
 */

namespace App\Http\Requests\Web;

use App\Domain\Vouchers;

class ReservationRequestForm extends PublicFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'serviceId' => ['required', 'string', 'max:64'],
            'packageId' => ['nullable', 'string', 'max:64'],
            // Canje de vale: el código es obligatorio solo si eligió "Canjear vale".
            'voucherCode' => ['nullable', 'required_if:packageId,'.Vouchers::PACKAGE_ID, 'string', 'regex:'.Vouchers::PATTERN],
            // Código Cliente AK de quien lo recomendó (opcional, programa de beneficios).
            'referralCode' => ['nullable', 'string', 'regex:/^\s*[Aa][Kk]-\d{4}-\d{3,}\s*$/'],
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
            'voucherCode.*' => 'Escribe el código de tu vale (letras y números)',
            'referralCode.*' => 'El código Cliente AK tiene la forma AK-2026-001',
            'eventDate.required' => 'Elige un día disponible en el calendario',
            'startTime.regex' => 'Elige una hora',
            'acceptsTerms.accepted' => 'Debes aceptar las condiciones para enviar',
        ] + parent::messages();
    }
}
