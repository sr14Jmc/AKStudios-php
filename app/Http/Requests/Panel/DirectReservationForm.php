<?php

/**
 * Contratación directa (Panel → Reservas → Registrar contratación): el
 * cliente ya contrató por WhatsApp, por teléfono o en el estudio, sin pasar
 * por una cotización. En un solo formulario llegan el cliente (de la lista o
 * nuevo), el servicio, el evento, el precio acordado y el adelanto recibido.
 */

namespace App\Http\Requests\Panel;

use App\Domain\CalendarDate;
use App\Domain\Payments;
use Illuminate\Validation\Rule;

class DirectReservationForm extends PanelFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $paid = fn () => $this->cents((string) $this->input('deposit')) > 0;

        return [
            'clientMode' => ['required', 'in:buscar,nuevo'],
            'clientId' => ['required_if:clientMode,buscar', 'nullable', 'uuid'],
            'fullName' => ['required_if:clientMode,nuevo', 'nullable', 'string', 'min:3', 'max:120'],
            'phone' => ['required_if:clientMode,nuevo', 'nullable', 'string', 'regex:/^\+?[0-9\s-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:191'],
            'serviceId' => ['required', 'string', 'max:64'],
            'packageId' => ['nullable', 'string', 'max:64'],
            'detail' => ['nullable', 'string', 'max:120'],
            'eventDate' => ['required', $this->calendarDate()],
            'startTime' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'location' => ['nullable', 'string', 'max:160'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'total' => ['required', $this->soles(), function (string $a, mixed $value, \Closure $fail) {
                if ($this->cents((string) $value) < 1) {
                    $fail('Escribe el precio acordado');
                }
            }],
            'deposit' => ['nullable', $this->soles()],
            'paidOn' => [Rule::requiredIf($paid), 'nullable', $this->calendarDate(), function (string $a, mixed $value, \Closure $fail) {
                if (is_string($value) && CalendarDate::isValid($value) && $value > CalendarDate::today(now())) {
                    $fail('La fecha del pago no puede ser futura');
                }
            }],
            'method' => [Rule::requiredIf($paid), 'nullable', Rule::in(array_keys(Payments::METHOD_LABELS))],
            'operationNumber' => ['nullable', 'string', 'max:60'],
            'status' => ['required', 'in:confirmada,pendiente'],
            'override' => ['nullable', 'boolean'],
            'idempotencyKey' => ['nullable', 'uuid'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'clientId.required_if' => 'Elige un cliente o escribe sus datos',
            'clientId.uuid' => 'Elige un cliente de la lista',
            'fullName.required_if' => 'Escribe el nombre completo',
            'fullName.min' => 'Escribe el nombre completo',
            'phone.required_if' => 'Escribe un número de WhatsApp válido',
            'phone.regex' => 'Escribe un número de WhatsApp válido',
            'email.email' => 'Correo no válido',
            'serviceId.required' => 'Elige el servicio',
            'eventDate.required' => 'Elige la fecha del evento',
            'startTime.regex' => 'Usa el formato HH:MM',
            'total.required' => 'Escribe el precio acordado',
            'paidOn.required' => 'Elige la fecha en que te pagó',
            'method.required' => 'Elige el medio de pago',
            'method.in' => 'Elige el medio de pago',
        ];
    }

    /** @return array<string, mixed> Datos para ReservationService::createDirect. */
    public function payload(): array
    {
        $v = $this->validated();
        $byClient = $v['clientMode'] === 'buscar';

        return [
            'clientId' => $byClient ? $v['clientId'] : null,
            'fullName' => $byClient ? null : trim($v['fullName']),
            'phone' => $byClient ? null : trim($v['phone']),
            'email' => $byClient ? null : $this->text($v['email'] ?? null),
            'serviceId' => $v['serviceId'],
            'packageId' => $this->text($v['packageId'] ?? null),
            'detail' => $this->text($v['detail'] ?? null),
            'eventDate' => $v['eventDate'],
            'startTime' => $this->text($v['startTime'] ?? null),
            'location' => $this->text($v['location'] ?? null),
            'notes' => $this->text($v['notes'] ?? null),
            'totalCents' => $this->cents($v['total']),
            'depositCents' => $this->cents($v['deposit'] ?? null),
            'paidOn' => $v['paidOn'] ?? null,
            'method' => $v['method'] ?? null,
            'operationNumber' => $this->text($v['operationNumber'] ?? null),
            'status' => $v['status'],
            'overrideAvailability' => (bool) ($v['override'] ?? false),
            'idempotencyKey' => $v['idempotencyKey'] ?? null,
        ];
    }
}
